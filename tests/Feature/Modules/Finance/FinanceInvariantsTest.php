<?php

namespace Tests\Feature\Modules\Finance;

use App\Modules\Finance\Data\PairwiseDebt;
use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\FinancialSummaryService;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class FinanceInvariantsTest extends TestCase
{
    use ConfirmsPurchases;
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_every_fixture_keeps_the_ledger_invariants(): void
    {
        $reports = [];

        [, $emptyHousing, $emptyMembers] = $this->household(2);
        $reports['empty'] = $this->assertFixture($emptyHousing, $emptyMembers);

        [, $transferHousing, $transferMembers, $category] = $this->household(3);
        [$payer, $consumer] = $transferMembers;
        $this->confirmLedger($this->makePurchase($transferHousing, $payer, $category, '40.00', [[
            'name' => 'Transfer',
            'total' => '40.00',
            'shares' => [$consumer->id => '40.00'],
        ]], [$payer->id => '40.00']), $payer);
        $reports['transfer'] = $this->assertFixture($transferHousing, $transferMembers);

        [, $manyHousing, $manyMembers, $manyCategory] = $this->household(2);
        foreach (['10.00', '5.50'] as $amount) {
            $this->confirmLedger($this->makePurchase($manyHousing, $manyMembers[0], $manyCategory, $amount, [[
                'name' => 'Many '.$amount,
                'total' => $amount,
                'shares' => [$manyMembers[1]->id => $amount],
            ]], [$manyMembers[0]->id => $amount]), $manyMembers[0]);
        }
        $reports['aggregate'] = $this->assertFixture($manyHousing, $manyMembers);

        [, $cancelledHousing, $cancelledMembers, $cancelledCategory] = $this->household(2);
        $cancelled = $this->confirmLedger($this->makePurchase($cancelledHousing, $cancelledMembers[0], $cancelledCategory, '15.00', [[
            'name' => 'Cancelled',
            'total' => '15.00',
            'shares' => [$cancelledMembers[1]->id => '15.00'],
        ]], [$cancelledMembers[0]->id => '15.00']), $cancelledMembers[0]);
        app(PurchaseService::class)->cancel($cancelled, $cancelledMembers[0], 'Cancelled so the invariant reads zeros.');
        $reports['cancelled'] = $this->assertFixture($cancelledHousing, $cancelledMembers);

        $scenario = $this->scenarioA();
        $reports['scenario_a'] = $this->assertFixture($scenario['housing'], [
            $scenario['ahmed'],
            $scenario['mohamed'],
            $scenario['ali'],
            $scenario['mahmoud'],
        ]);

        $this->assertSame('0.00', $reports['scenario_a']['sum_nets']);
        $this->assertSame($reports['scenario_a']['receivables'], $reports['scenario_a']['payables']);
    }

    /**
     * @param  list<HousingMember>  $members
     * @return array<string, string>
     */
    private function assertFixture($housing, array $members): array
    {
        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing);
        $sumNets = $this->sumNets($balances);
        $this->assertSame('0.00', $sumNets);

        $overview = app(FinancialSummaryService::class)->overview($housing);
        $this->assertSame($overview->totalReceivables, $overview->totalPayables);
        $this->assertSame($overview->totalExpenses, $overview->totalContributions);
        $this->assertSame($overview->totalContributions, $overview->totalConsumption);

        $positive = Money::zero();
        $negative = Money::zero();

        foreach ($balances as $balance) {
            $net = Money::of($balance->netBalance);

            if ($net->isPositive()) {
                $positive = $positive->plus($net);
            } elseif ($net->isNegative()) {
                $negative = $negative->plus(Money::zero()->minus($net));
            }
        }

        $this->assertSame($overview->totalReceivables, $positive->amount());
        $this->assertSame($overview->totalPayables, $negative->amount());

        $debts = app(DebtCalculationService::class);
        $netFromDebts = Money::zero();

        foreach ($members as $member) {
            $outstanding = $debts->outstandingDebtsForMember($member);
            $receivable = Money::zero();
            $payable = Money::zero();

            foreach ($outstanding['receivables_from'] as $debt) {
                $this->assertInstanceOf(PairwiseDebt::class, $debt);
                $receivable = $receivable->plus(Money::of($debt->amount));
            }

            foreach ($outstanding['payables_to'] as $debt) {
                $payable = $payable->plus(Money::of($debt->amount));
            }

            $netFromDebts = $netFromDebts->plus($receivable->minus($payable));
        }

        $this->assertSame($sumNets, $netFromDebts->amount());

        return [
            'sum_nets' => $sumNets,
            'receivables' => $overview->totalReceivables,
            'payables' => $overview->totalPayables,
            'net_from_debts' => $netFromDebts->amount(),
        ];
    }
}
