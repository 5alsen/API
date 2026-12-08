<?php

namespace Tests\Feature\Acceptance;

use App\Modules\Categories\Models\Category;
use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

/**
 * A second confirmed purchase must add its own pairwise rows and must not
 * rewrite the allocations already stored for the first purchase.
 */
class EndToEndScenarioBTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_a_second_purchase_aggregates_balances_without_rewriting_the_first_ledger(): void
    {
        $scenario = $this->scenarioA();
        $firstRows = PurchaseDebtAllocation::query()
            ->where('purchase_id', $scenario['purchase']->id)
            ->orderBy('id')
            ->get()
            ->map(fn (PurchaseDebtAllocation $row): array => [
                $row->debtor_member_id,
                $row->creditor_member_id,
                (string) $row->amount,
            ])
            ->all();

        $this->assertSame([
            [$scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'],
            [$scenario['mahmoud']->id, $scenario['mohamed']->id, '16.67'],
        ], $firstRows);

        $categoryId = $scenario['purchase']->items()->value('category_id');
        $category = Category::query()->findOrFail($categoryId);
        $second = $this->makePurchase($scenario['housing'], $scenario['ahmed'], $category, '40.00', [[
            'name' => 'Tea',
            'total' => '40.00',
            'shares' => [$scenario['ahmed']->id => '40.00'],
        ]], [
            $scenario['ali']->id => '40.00',
        ]);
        $this->assertSuccessEnvelope($this->confirmPurchase($second));

        $firstAfter = PurchaseDebtAllocation::query()
            ->where('purchase_id', $scenario['purchase']->id)
            ->orderBy('id')
            ->get()
            ->map(fn (PurchaseDebtAllocation $row): array => [
                $row->debtor_member_id,
                $row->creditor_member_id,
                (string) $row->amount,
            ])
            ->all();
        $this->assertSame($firstRows, $firstAfter);

        $secondRows = PurchaseDebtAllocation::query()
            ->where('purchase_id', $second->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(1, $secondRows);
        $this->assertSame($scenario['ahmed']->id, $secondRows[0]->debtor_member_id);
        $this->assertSame($scenario['ali']->id, $secondRows[0]->creditor_member_id);
        $this->assertSame('40.00', (string) $secondRows[0]->amount);

        $balances = $this->getJson('/api/v1/finance/balances');
        $this->assertSuccessEnvelope($balances);
        $byName = collect($balances->json('data'))->keyBy('display_name');
        $this->assertSame('100.00', $byName['Ahmed']['total_paid']);
        $this->assertSame('123.34', $byName['Ahmed']['total_consumed']);
        $this->assertSame('-23.34', $byName['Ahmed']['net_balance']);
        $this->assertSame('150.00', $byName['Mohamed']['total_paid']);
        $this->assertSame('133.33', $byName['Mohamed']['total_consumed']);
        $this->assertSame('16.67', $byName['Mohamed']['net_balance']);
        $this->assertSame('90.00', $byName['Ali']['total_paid']);
        $this->assertSame('50.00', $byName['Ali']['total_consumed']);
        $this->assertSame('40.00', $byName['Ali']['net_balance']);
        $this->assertSame('0.00', $byName['Mahmoud']['total_paid']);
        $this->assertSame('33.33', $byName['Mahmoud']['total_consumed']);
        $this->assertSame('-33.33', $byName['Mahmoud']['net_balance']);

        $nets = Money::zero();
        foreach ($balances->json('data') as $row) {
            $this->assertIsString($row['net_balance']);
            $nets = $nets->plus(Money::of($row['net_balance']));
        }
        $this->assertSame('0.00', $nets->amount());
        $this->assertSame('0.00', $this->sumNets(app(BalanceCalculationService::class)->balancesForHousing($scenario['housing'])));

        $debts = $this->getJson('/api/v1/finance/debts?per_page=100');
        $this->assertSuccessEnvelope($debts);
        $this->assertSame(3, $debts->json('meta.total'));
        $pairs = collect($debts->json('data'))->map(fn (array $row): array => [
            $row['debtor']['id'],
            $row['creditor']['id'],
            $row['amount'],
        ])->all();
        $this->assertSame([
            [$scenario['ahmed']->id, $scenario['ali']->id, '40.00'],
            [$scenario['mahmoud']->id, $scenario['ahmed']->id, '16.66'],
            [$scenario['mahmoud']->id, $scenario['mohamed']->id, '16.67'],
        ], $pairs);

        $details = $this->getJson('/api/v1/finance/member-balances');
        $this->assertSuccessEnvelope($details);
        $receivables = Money::zero();
        $payables = Money::zero();
        foreach ($details->json('data') as $row) {
            $this->assertIsString($row['total_receivables']);
            $this->assertIsString($row['total_payables']);
            $receivables = $receivables->plus(Money::of($row['total_receivables']));
            $payables = $payables->plus(Money::of($row['total_payables']));
        }
        $this->assertSame('73.33', $receivables->amount());
        $this->assertSame('73.33', $payables->amount());
    }
}
