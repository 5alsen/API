<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseItemParticipantCrudTest extends TestCase
{
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_equal_split_of_one_hundred_across_two_members(): void
    {
        [$purchaseId, $itemId, $members] = $this->itemOf('100.00', 2);

        $this->addParticipant($itemId, $members[0]);
        $this->addParticipant($itemId, $members[1]);

        $shares = $this->sharesByMemberId($itemId);

        $this->assertSame(['50.00', '50.00'], array_values($shares));
    }

    public function test_equal_split_of_one_hundred_across_three_members_gives_the_extra_cent_to_the_lowest_id(): void
    {
        [$purchaseId, $itemId, $members] = $this->itemOf('100.00', 3);

        foreach ($members as $member) {
            $this->addParticipant($itemId, $member);
        }

        $response = $this->getJson('/api/v1/purchase-items/'.$itemId.'/participants');
        $this->assertSuccessEnvelope($response);

        $shares = collect($response->json('data'))
            ->sortBy('member.id')
            ->pluck('share_amount')
            ->values()
            ->all();

        $this->assertSame(['33.34', '33.33', '33.33'], $shares);
        $this->assertSame($members[0]->id, $response->json('data.0.member.id'));
    }

    public function test_custom_shares_must_sum_to_the_item_total(): void
    {
        [$purchaseId, $itemId, $members] = $this->itemOf('100.00', 2);

        $this->addParticipant($itemId, $members[0]);
        $custom = $this->postJson('/api/v1/purchase-items/'.$itemId.'/participants', [
            'member_id' => $members[1]->id,
            'share_amount' => '40.00',
        ]);

        $this->assertSuccessEnvelope($custom, 201);
        $custom->assertJsonPath('data.share_amount', '40.00');
        $this->assertSame([
            $members[0]->id => '60.00',
            $members[1]->id => '40.00',
        ], $this->sharesByMemberId($itemId));
    }

    public function test_custom_shares_that_do_not_sum_to_the_item_total_are_rejected(): void
    {
        [$purchaseId, $itemId, $members] = $this->itemOf('100.00', 3);
        $created = [];

        foreach ($members as $member) {
            $created[] = $this->addParticipant($itemId, $member);
        }

        $response = $this->putJson('/api/v1/purchase-items/'.$itemId.'/participants/'.$created[0]->json('data.id'), [
            'member_id' => $members[0]->id,
            'share_amount' => '10.00',
        ]);

        $this->assertErrorEnvelope($response, 422, 'BUSINESS_RULE_VIOLATION', 'shares_mismatch');
        $this->assertHasMessage($response);
        $this->assertSame(['33.34', '33.33', '33.33'], array_values($this->sharesByMemberId($itemId)));
    }

    public function test_items_can_have_different_participants_and_a_payer_need_not_consume(): void
    {
        [$user, $housing, $payer] = $this->makeAdminHousing();
        [, $consumer] = $this->makeHousingMember($housing);
        [, $otherConsumer] = $this->makeHousingMember($housing);
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');
        $firstItem = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'unit_price' => '20.00',
        ]))->json('data.id');
        $secondItem = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'product_name' => 'Soap',
            'unit_price' => '15.00',
        ]))->json('data.id');

        $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $payer->id,
            'amount' => '35.00',
        ])->assertCreated();

        $this->postJson('/api/v1/purchase-items/'.$firstItem.'/participants', [
            'member_id' => $consumer->id,
        ])->assertCreated();
        $this->postJson('/api/v1/purchase-items/'.$secondItem.'/participants', [
            'member_id' => $otherConsumer->id,
        ])->assertCreated();

        $this->assertSame([$consumer->id => '20.00'], $this->sharesByMemberId($firstItem));
        $this->assertSame([$otherConsumer->id => '15.00'], $this->sharesByMemberId($secondItem));
    }

    public function test_duplicate_inactive_and_foreign_participants_are_rejected(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        [, $inactive] = $this->makeHousingMember($housing);
        $inactive->update(['status' => MemberStatus::Inactive]);
        [, , $foreign] = $this->makeAdminHousing();
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');
        $itemId = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'unit_price' => '12.00',
        ]))->json('data.id');

        $this->postJson('/api/v1/purchase-items/'.$itemId.'/participants', [
            'member_id' => $member->id,
        ])->assertCreated();

        $duplicate = $this->postJson('/api/v1/purchase-items/'.$itemId.'/participants', [
            'member_id' => $member->id,
        ]);
        $this->assertErrorEnvelope($duplicate, 422, 'VALIDATION_ERROR');
        $duplicate->assertJsonValidationErrors('member_id');

        foreach ([$inactive->id, $foreign->id] as $memberId) {
            $response = $this->postJson('/api/v1/purchase-items/'.$itemId.'/participants', [
                'member_id' => $memberId,
            ]);
            $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
            $response->assertJsonValidationErrors('member_id');
        }
    }

    public function test_removing_a_participant_from_an_equal_split_reallocates_the_remainder(): void
    {
        [$purchaseId, $itemId, $members] = $this->itemOf('100.00', 3);
        $created = [];

        foreach ($members as $member) {
            $created[] = $this->addParticipant($itemId, $member);
        }

        $deleted = $this->deleteJson('/api/v1/purchase-items/'.$itemId.'/participants/'.$created[0]->json('data.id'));
        $this->assertSuccessEnvelope($deleted);
        $this->assertNull($deleted->json('data'));
        $this->assertHasMessage($deleted);

        $this->assertSame([
            $members[1]->id => '50.00',
            $members[2]->id => '50.00',
        ], $this->sharesByMemberId($itemId));
    }

    /**
     * @return array{0: int, 1: int, 2: list<HousingMember>}
     */
    private function itemOf(string $unitPrice, int $extraMembers): array
    {
        [$user, $housing, $author] = $this->makeAdminHousing();
        $members = [$author];

        for ($index = 1; $index < $extraMembers; $index++) {
            [, $member] = $this->makeHousingMember($housing);
            $members[] = $member;
        }

        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);
        $purchaseId = $this->postJson('/api/v1/purchases', $this->purchasePayload())->json('data.id');
        $itemId = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'quantity' => '1.000',
            'unit_price' => $unitPrice,
        ]))->json('data.id');

        return [$purchaseId, $itemId, $members];
    }

    private function addParticipant(int $itemId, HousingMember $member): TestResponse
    {
        $response = $this->postJson('/api/v1/purchase-items/'.$itemId.'/participants', [
            'member_id' => $member->id,
        ]);
        $response->assertCreated();

        return $response;
    }

    /**
     * @return array<int, string>
     */
    private function sharesByMemberId(int $itemId): array
    {
        $response = $this->getJson('/api/v1/purchase-items/'.$itemId.'/participants?per_page=100');
        $response->assertOk();

        $shares = [];

        foreach ($response->json('data') as $row) {
            $shares[$row['member']['id']] = $row['share_amount'];
        }

        ksort($shares);

        return $shares;
    }
}
