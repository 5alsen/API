<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class MoneyIntegerSafetyTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_money_values_are_decimal_strings_in_json(): void
    {
        [$user, $housing, $member] = $this->makeAdminHousing();
        [, $other] = $this->makeHousingMember($housing);
        $category = Category::factory()->create(['housing_id' => $housing->id]);
        Sanctum::actingAs($user);

        $purchase = $this->postJson('/api/v1/purchases', $this->purchasePayload());
        $purchaseId = $purchase->json('data.id');
        $this->assertMoneyString($purchase, 'data.total_amount');
        $this->assertStringContainsString('"total_amount":"0.00"', $purchase->getContent());

        $item = $this->postJson('/api/v1/purchases/'.$purchaseId.'/items', $this->itemPayload($category->id, [
            'quantity' => '2.5',
            'unit_price' => '40.00',
        ]));
        $this->assertMoneyString($item, 'data.unit_price');
        $this->assertMoneyString($item, 'data.total_price');
        $this->assertMatchesRegularExpression('/^\d+\.\d{3}$/', $item->json('data.quantity'));
        $this->assertStringContainsString('"unit_price":"40.00"', $item->getContent());
        $this->assertStringContainsString('"total_price":"100.00"', $item->getContent());

        $payment = $this->postJson('/api/v1/purchases/'.$purchaseId.'/payments', [
            'member_id' => $member->id,
            'amount' => '12.50',
        ]);
        $this->assertMoneyString($payment, 'data.amount');
        $this->assertStringContainsString('"amount":"12.50"', $payment->getContent());

        $this->postJson('/api/v1/purchase-items/'.$item->json('data.id').'/participants', [
            'member_id' => $member->id,
        ])->assertCreated();
        $participant = $this->postJson('/api/v1/purchase-items/'.$item->json('data.id').'/participants', [
            'member_id' => $other->id,
            'share_amount' => '40.00',
        ]);
        $this->assertMoneyString($participant, 'data.share_amount');
        $this->assertStringContainsString('"share_amount":"40.00"', $participant->getContent());

        $shown = $this->getJson('/api/v1/purchases/'.$purchaseId);
        $this->assertMoneyString($shown, 'data.total_amount');
        $this->assertSame('100.00', $shown->json('data.total_amount'));
    }

    public function test_allocation_amounts_are_two_decimal_strings(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [
            ['name' => 'Meal', 'total' => '100.00', 'shares' => [$m1->id => '50.00', $m2->id => '50.00']],
            ['name' => 'Drinks', 'total' => '100.00', 'shares' => [$m2->id => '50.00', $m3->id => '50.00']],
            ['name' => 'Sweets', 'total' => '100.00', 'shares' => [$m1->id => '33.34', $m2->id => '33.33', $m4->id => '33.33']],
        ], [$m1->id => '100.00', $m2->id => '150.00', $m3->id => '50.00']);

        $response = $this->confirmPurchase($purchase);

        $response->assertOk();
        foreach ($response->json('data.debt_allocations') as $row) {
            $this->assertIsString($row['amount']);
            $this->assertIsNotFloat($row['amount']);
            $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $row['amount']);
        }
        $this->assertSame('16.66', $response->json('data.debt_allocations.0.amount'));
        $this->assertSame('16.67', $response->json('data.debt_allocations.1.amount'));
        $this->assertStringContainsString('"amount":"16.66"', $response->getContent());
        $this->assertStringContainsString('"amount":"16.67"', $response->getContent());
    }

    private function assertMoneyString(\Illuminate\Testing\TestResponse $response, string $path): void
    {
        $value = $response->json($path);

        $this->assertIsString($value);
        $this->assertMatchesRegularExpression('/^\d+\.\d{2}$/', $value);
    }
}
