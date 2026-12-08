<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Models\Purchase;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchasePaymentCrudTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_one_or_many_contributors_are_accepted_without_being_consumers(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        [, $second] = $this->makeHousingMember($housing);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $first = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $author->id,
            'amount' => '25.50',
            'notes' => 'Cash',
        ]);
        $this->assertSuccessEnvelope($first, 201);
        $first->assertJsonPath('data.amount', '25.50');
        $first->assertJsonPath('data.member.id', $author->id);
        $first->assertJsonPath('data.member.display_name', $author->display_name);
        $this->assertIsString($first->json('data.amount'));

        $other = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $second->id,
            'amount' => '10.00',
        ]);
        $this->assertSuccessEnvelope($other, 201);

        $duplicate = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $author->id,
            'amount' => '1.00',
        ]);
        $this->assertErrorEnvelope($duplicate, 422, 'VALIDATION_ERROR');
        $duplicate->assertJsonValidationErrors('member_id');
    }

    public function test_non_positive_amounts_are_rejected(): void
    {
        [$user, , $author] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        foreach (['0', '-1.00'] as $amount) {
            $response = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
                'member_id' => $author->id,
                'amount' => $amount,
            ]);
            $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
            $response->assertJsonValidationErrors('amount');
        }
    }

    public function test_inactive_or_foreign_member_is_rejected(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        [, $inactive] = $this->makeHousingMember($housing);
        $inactive->update(['status' => MemberStatus::Inactive]);
        [, , $foreign] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        $inactiveResponse = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $inactive->id,
            'amount' => '5.00',
        ]);
        $this->assertErrorEnvelope($inactiveResponse, 422, 'VALIDATION_ERROR');
        $inactiveResponse->assertJsonValidationErrors('member_id');

        $foreignResponse = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $foreign->id,
            'amount' => '5.00',
        ]);
        $this->assertErrorEnvelope($foreignResponse, 422, 'VALIDATION_ERROR');
        $foreignResponse->assertJsonValidationErrors('member_id');

        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $author->id,
            'amount' => '5.00',
        ])->assertCreated();
    }

    public function test_update_amount_on_a_draft_and_reject_a_confirmed_purchase(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');
        $paymentId = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $author->id,
            'amount' => '5.00',
        ])->json('data.id');

        $updated = $this->putJson('/api/v1/purchases/'.$purchaseId.'/payments/'.$paymentId, [
            'member_id' => $author->id,
            'amount' => '8.25',
        ]);
        $this->assertSuccessEnvelope($updated);
        $updated->assertJsonPath('data.amount', '8.25');

        $confirmed = Purchase::factory()->confirmed()->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
        ]);
        $confirmedPayment = $confirmed->payments()->create([
            'member_id' => $author->id,
            'amount' => '4.00',
        ]);

        $rejected = $this->putJson('/api/v1/purchases/'.$confirmed->id.'/payments/'.$confirmedPayment->id, [
            'member_id' => $author->id,
            'amount' => '9.00',
        ]);
        $this->assertErrorEnvelope($rejected, 422, 'BUSINESS_RULE_VIOLATION', 'purchase_not_draft');
        $this->assertSame('4.00', $confirmedPayment->fresh()->amount);
    }

    public function test_payment_index_is_paginated(): void
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        [, $second] = $this->makeHousingMember($housing);
        [, $third] = $this->makeHousingMember($housing);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');

        foreach ([$author, $second, $third] as $member) {
            $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
                'member_id' => $member->id,
                'amount' => '1.00',
            ])->assertCreated();
        }

        $response = $this->getJson('/api/v1/purchases/'.$purchaseId.'/payments?per_page=2');

        $this->assertSuccessEnvelope($response);
        $this->assertPaginationMeta($response);
        $response->assertJsonPath('meta.per_page', 2);
        $response->assertJsonPath('meta.total', 3);
        $response->assertJsonPath('meta.last_page', 2);
        $this->assertCount(2, $response->json('data'));
    }
}
