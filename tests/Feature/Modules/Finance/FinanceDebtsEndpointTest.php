<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Purchases\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class FinanceDebtsEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_scenario_a_returns_two_pairwise_debts(): void
    {
        $scenario = $this->scenarioA();

        $response = $this->getJson('/api/v1/finance/debts');

        $this->assertSuccessEnvelope($response);
        $this->assertTrue($response->json('success'));
        $this->assertPaginationMeta($response);
        $this->assertSame('Debts retrieved.', $response->json('message'));
        $this->assertNull($response->json('errors'));
        $this->assertSame(2, $response->json('meta.total'));
        $this->assertSame(20, $response->json('meta.per_page'));
        $this->assertCount(2, $response->json('data'));

        $this->assertSame($scenario['mahmoud']->id, $response->json('data.0.debtor.id'));
        $this->assertSame('Mahmoud', $response->json('data.0.debtor.display_name'));
        $this->assertSame($scenario['ahmed']->id, $response->json('data.0.creditor.id'));
        $this->assertSame('Ahmed', $response->json('data.0.creditor.display_name'));
        $this->assertSame('16.66', $response->json('data.0.amount'));
        $this->assertSame($scenario['mohamed']->id, $response->json('data.1.creditor.id'));
        $this->assertSame('16.67', $response->json('data.1.amount'));
    }

    public function test_filters_and_pagination(): void
    {
        $scenario = $this->scenarioA();

        $byDebtor = $this->getJson('/api/v1/finance/debts?debtor_id='.$scenario['mahmoud']->id);
        $this->assertSame(2, $byDebtor->json('meta.total'));

        $byCreditor = $this->getJson('/api/v1/finance/debts?creditor_id='.$scenario['ahmed']->id);
        $this->assertSame(1, $byCreditor->json('meta.total'));
        $this->assertSame('16.66', $byCreditor->json('data.0.amount'));

        $minimum = $this->getJson('/api/v1/finance/debts?min_amount=16.67');
        $this->assertSame(1, $minimum->json('meta.total'));
        $this->assertSame('16.67', $minimum->json('data.0.amount'));

        $page = $this->getJson('/api/v1/finance/debts?per_page=1');
        $this->assertSame(1, $page->json('meta.per_page'));
        $this->assertSame(2, $page->json('meta.total'));
        $this->assertSame(2, $page->json('meta.last_page'));
        $this->assertCount(1, $page->json('data'));
        $this->assertSame('16.66', $page->json('data.0.amount'));

        $clamped = $this->getJson('/api/v1/finance/debts?per_page=500');
        $this->assertSame(100, $clamped->json('meta.per_page'));
    }

    public function test_a_debtor_outside_the_housing_is_rejected(): void
    {
        $this->scenarioA();
        [, , $outsider] = $this->makeAdminHousing(['name' => 'Outsider']);

        $response = $this->getJson('/api/v1/finance/debts?debtor_id='.$outsider->id);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
    }

    public function test_cancelled_purchases_and_other_housings_contribute_nothing(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;
        $purchase = $this->makePurchase($housing, $creditor, $category, '9.00', [[
            'name' => 'Void',
            'total' => '9.00',
            'shares' => [$debtor->id => '9.00'],
        ]], [$creditor->id => '9.00']);
        $this->confirmPurchase($purchase)->assertOk();
        app(PurchaseService::class)->cancel($purchase->fresh(), $creditor, 'Cancelled so the debt list stays empty.');

        $response = $this->getJson('/api/v1/finance/debts');
        $this->assertSame(0, $response->json('meta.total'));
        $this->assertSame([], $response->json('data'));

        [$otherUser] = $this->makeAdminHousing(['name' => 'Other']);
        Sanctum::actingAs($otherUser);
        $isolated = $this->getJson('/api/v1/finance/debts');
        $this->assertSame(0, $isolated->json('meta.total'));
    }
}
