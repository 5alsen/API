<?php

namespace Tests\Unit\Modules\Finance;

use App\Modules\Finance\Data\OutstandingObligation;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class DebtCalculationServiceTest extends TestCase
{
    use BuildsAllocationExamples;
    use ConfirmsPurchases;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_no_allocations_returns_an_empty_list(): void
    {
        [, $housing, $members] = $this->household(2);
        $service = app(DebtCalculationService::class);

        $this->assertCount(0, $service->outstandingDebtsForHousing($housing));
        $this->assertSame('0.00', $service->outstandingBetween($members[0], $members[1]));
        $this->assertTrue($service->confirmedSettlementsForHousing($housing)->isEmpty());
    }

    public function test_a_single_allocation_is_one_obligation(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;
        $this->confirmLedger($this->makePurchase($housing, $creditor, $category, '18.00', [[
            'name' => 'Oil',
            'total' => '18.00',
            'shares' => [$debtor->id => '18.00'],
        ]], [$creditor->id => '18.00']), $creditor);

        $service = app(DebtCalculationService::class);
        $debts = $service->outstandingDebtsForHousing($housing);

        $this->assertCount(1, $debts);
        $this->assertSame($debtor->id, $debts[0]->debtorId);
        $this->assertSame($creditor->id, $debts[0]->creditorId);
        $this->assertSame('18.00', $debts[0]->amount);
        $this->assertSame('18.00', $service->outstandingBetween($debtor, $creditor));
        $this->assertSame('0.00', $service->outstandingBetween($creditor, $debtor));

        $forDebtor = $service->outstandingDebtsForMember($debtor);
        $this->assertCount(0, $forDebtor['receivables_from']);
        $this->assertCount(1, $forDebtor['payables_to']);
        $this->assertSame('payable', $forDebtor['payables_to'][0]->direction);
        $this->assertSame($creditor->id, $forDebtor['payables_to'][0]->counterpartyId);
        $this->assertSame($creditor->display_name, $forDebtor['payables_to'][0]->counterpartyName);
        $this->assertSame('18.00', $forDebtor['payables_to'][0]->amount);

        $forCreditor = $service->outstandingDebtsForMember($creditor);
        $this->assertSame('receivable', $forCreditor['receivables_from'][0]->direction);
        $this->assertSame($debtor->id, $forCreditor['receivables_from'][0]->counterpartyId);
    }

    public function test_the_same_pair_aggregates_across_purchases(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;

        foreach (['10.00', '7.25'] as $amount) {
            $this->confirmLedger($this->makePurchase($housing, $creditor, $category, $amount, [[
                'name' => 'Repeat '.$amount,
                'total' => $amount,
                'shares' => [$debtor->id => $amount],
            ]], [$creditor->id => $amount]), $creditor);
        }

        $debts = app(DebtCalculationService::class)->outstandingDebtsForHousing($housing);

        $this->assertCount(1, $debts);
        $this->assertSame('17.25', $debts[0]->amount);
        $this->assertSame(2, PurchaseDebtAllocation::query()->where('debtor_member_id', $debtor->id)->count());
    }

    public function test_cancelled_purchases_are_excluded_even_when_allocation_rows_remain(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;
        $purchase = $this->confirmLedger($this->makePurchase($housing, $creditor, $category, '9.00', [[
            'name' => 'Void',
            'total' => '9.00',
            'shares' => [$debtor->id => '9.00'],
        ]], [$creditor->id => '9.00']), $creditor);
        $this->cancelLedger($purchase, $creditor);

        $this->assertGreaterThan(0, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
        $this->assertCount(0, app(DebtCalculationService::class)->outstandingDebtsForHousing($housing));
        $this->assertSame('0.00', app(DebtCalculationService::class)->outstandingBetween($debtor, $creditor));
    }

    public function test_debts_are_sorted_by_debtor_then_creditor(): void
    {
        [, $housing, $members, $category] = $this->household(3);
        [$first, $second, $third] = $members;

        $this->confirmLedger($this->makePurchase($housing, $third, $category, '4.00', [[
            'name' => 'Later debtor',
            'total' => '4.00',
            'shares' => [$second->id => '4.00'],
        ]], [$third->id => '4.00']), $first);
        $this->confirmLedger($this->makePurchase($housing, $second, $category, '3.00', [[
            'name' => 'Earlier debtor',
            'total' => '3.00',
            'shares' => [$first->id => '3.00'],
        ]], [$second->id => '3.00']), $first);

        $pairs = app(DebtCalculationService::class)->outstandingDebtsForHousing($housing)
            ->map(fn (OutstandingObligation $debt): array => [$debt->debtorId, $debt->creditorId])
            ->all();

        $sorted = $pairs;
        usort($sorted, fn (array $left, array $right): int => $left <=> $right);

        $this->assertSame($sorted, $pairs);
        $this->assertSame([$first->id, $second->id], $pairs[0]);
    }

    public function test_settlement_subtraction_is_applied_through_the_empty_hook(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;
        $this->confirmLedger($this->makePurchase($housing, $creditor, $category, '10.00', [[
            'name' => 'Settled later',
            'total' => '10.00',
            'shares' => [$debtor->id => '10.00'],
        ]], [$creditor->id => '10.00']), $creditor);

        $partial = Mockery::mock(DebtCalculationService::class)->makePartial();
        $partial->shouldReceive('confirmedSettlementsForHousing')->andReturn(collect([
            ['from_member_id' => $debtor->id, 'to_member_id' => $creditor->id, 'total' => '4.00'],
        ]));

        $debts = $partial->outstandingDebtsForHousing($housing);
        $this->assertCount(1, $debts);
        $this->assertSame('6.00', $debts[0]->amount);
        $this->assertSame('6.00', $partial->outstandingBetween($debtor, $creditor));

        $settled = Mockery::mock(DebtCalculationService::class)->makePartial();
        $settled->shouldReceive('confirmedSettlementsForHousing')->andReturn(collect([
            ['from_member_id' => $debtor->id, 'to_member_id' => $creditor->id, 'total' => '10.00'],
        ]));
        $this->assertCount(0, $settled->outstandingDebtsForHousing($housing));
        $this->assertSame('0.00', $settled->outstandingBetween($debtor, $creditor));

        $excess = Mockery::mock(DebtCalculationService::class)->makePartial();
        $excess->shouldReceive('confirmedSettlementsForHousing')->andReturn(collect([
            ['from_member_id' => $debtor->id, 'to_member_id' => $creditor->id, 'total' => '10.01'],
        ]));
        $this->assertCount(0, $excess->outstandingDebtsForHousing($housing));
        $this->assertSame('0.00', $excess->outstandingBetween($debtor, $creditor));
    }
}
