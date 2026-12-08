<?php

namespace Tests\Unit\Modules\Finance;

use App\Modules\Finance\Services\FinancialSummaryService;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Settlements\Services\SettlementService;
use App\Shared\Enums\MemberStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class FinancialSummaryServiceTest extends TestCase
{
    use BuildsAllocationExamples;
    use ConfirmsPurchases;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_an_empty_housing_is_zero(): void
    {
        [, $housing] = $this->household(2);
        $overview = app(FinancialSummaryService::class)->overview($housing);

        $this->assertSame(0, $overview->confirmedPurchaseCount);
        $this->assertSame('0.00', $overview->totalExpenses);
        $this->assertSame('0.00', $overview->totalContributions);
        $this->assertSame('0.00', $overview->totalConsumption);
        $this->assertSame('0.00', $overview->totalReceivables);
        $this->assertSame('0.00', $overview->totalPayables);
        $this->assertSame(2, $overview->activeMemberCount);
        $this->assertSame($overview->totalReceivables, $overview->totalPayables);
        $this->assertSame($overview->totalExpenses, $overview->totalContributions);
        $this->assertSame($overview->totalContributions, $overview->totalConsumption);
    }

    public function test_confirmed_totals_match_and_drafts_and_cancellations_are_ignored(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $members[0]->forceFill(['status' => MemberStatus::Active])->save();

        $this->confirmLedger($this->makePurchase($housing, $payer, $category, '30.00', [[
            'name' => 'Kept',
            'total' => '30.00',
            'shares' => [$consumer->id => '30.00'],
        ]], [$payer->id => '30.00']), $payer);

        $this->makePurchase($housing, $payer, $category, '50.00', [[
            'name' => 'Draft',
            'total' => '50.00',
            'shares' => [$consumer->id => '50.00'],
        ]], [$payer->id => '50.00']);

        $cancelled = $this->confirmLedger($this->makePurchase($housing, $payer, $category, '20.00', [[
            'name' => 'Cancelled',
            'total' => '20.00',
            'shares' => [$consumer->id => '20.00'],
        ]], [$payer->id => '20.00']), $payer);
        $this->cancelLedger($cancelled, $payer);

        $overview = app(FinancialSummaryService::class)->overview($housing);

        $this->assertSame(1, $overview->confirmedPurchaseCount);
        $this->assertSame('30.00', $overview->totalExpenses);
        $this->assertSame('30.00', $overview->totalContributions);
        $this->assertSame('30.00', $overview->totalConsumption);
        $this->assertSame('30.00', $overview->totalReceivables);
        $this->assertSame('30.00', $overview->totalPayables);
        $this->assertSame(2, $overview->activeMemberCount);
    }

    public function test_date_range_filters_purchased_at(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;

        $january = $this->makePurchase($housing, $payer, $category, '10.00', [[
            'name' => 'January',
            'total' => '10.00',
            'shares' => [$consumer->id => '10.00'],
        ]], [$payer->id => '10.00']);
        $january->forceFill(['purchased_at' => '2026-01-10 09:00:00'])->save();
        $this->confirmLedger($january, $payer);

        $june = $this->makePurchase($housing, $payer, $category, '22.00', [[
            'name' => 'June',
            'total' => '22.00',
            'shares' => [$consumer->id => '22.00'],
        ]], [$payer->id => '22.00']);
        $june->forceFill(['purchased_at' => '2026-06-02 09:00:00'])->save();
        $this->confirmLedger($june, $payer);

        $service = app(FinancialSummaryService::class);
        $ranged = $service->overview($housing, '2026-06-01', '2026-06-30');
        $all = $service->overview($housing);

        $this->assertSame(1, $ranged->confirmedPurchaseCount);
        $this->assertSame('22.00', $ranged->totalExpenses);
        $this->assertSame('22.00', $ranged->totalContributions);
        $this->assertSame('22.00', $ranged->totalConsumption);
        $this->assertSame('32.00', $ranged->totalReceivables);
        $this->assertSame('32.00', $ranged->totalPayables);
        $this->assertSame(2, $all->confirmedPurchaseCount);
        $this->assertSame('32.00', $all->totalExpenses);
        $this->assertSame('32.00', $all->totalReceivables);
    }

    public function test_overview_stays_within_eight_queries(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $this->confirmLedger($this->makePurchase($housing, $payer, $category, '6.00', [[
            'name' => 'Query',
            'total' => '6.00',
            'shares' => [$consumer->id => '6.00'],
        ]], [$payer->id => '6.00']), $payer);

        DB::flushQueryLog();
        DB::enableQueryLog();
        app(FinancialSummaryService::class)->overview($housing);

        $this->assertLessThanOrEqual(8, count(DB::getQueryLog()));
    }

    public function test_a_broken_ledger_throws_outside_production(): void
    {
        [, $housing, $members] = $this->household(1);
        Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $members[0]->id,
            'status' => 'confirmed',
            'total_amount' => '10.00',
            'purchased_at' => '2026-03-01 00:00:00',
        ]);

        $this->expectException(RuntimeException::class);
        app(FinancialSummaryService::class)->overview($housing);
    }

    public function test_receivables_follow_outstanding_through_settlement_and_cancellation(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$creditor, $debtor] = $members;
        $this->confirmLedger($this->makePurchase($housing, $creditor, $category, '30.00', [[
            'name' => 'Debt',
            'total' => '30.00',
            'shares' => [$debtor->id => '30.00'],
        ]], [$creditor->id => '30.00']), $creditor);

        $service = app(FinancialSummaryService::class);
        $settlements = app(SettlementService::class);
        $before = $service->overview($housing);
        $this->assertSame('30.00', $before->totalReceivables);
        $this->assertSame($before->totalReceivables, $before->totalPayables);

        $pending = $settlements->create($creditor, [
            'from_member_id' => $debtor->id,
            'to_member_id' => $creditor->id,
            'amount' => '10.00',
            'paid_at' => '2026-12-01 10:00:00',
        ]);
        $this->assertSame('30.00', $service->overview($housing)->totalReceivables);

        $settlements->confirm($pending, $creditor);
        $confirmed = $service->overview($housing);
        $this->assertSame('20.00', $confirmed->totalReceivables);
        $this->assertSame($confirmed->totalReceivables, $confirmed->totalPayables);

        $settlements->cancel($pending->fresh(), $creditor, 'Reversed so the outstanding debt returns.');
        $cancelled = $service->overview($housing);
        $this->assertSame('30.00', $cancelled->totalReceivables);
        $this->assertSame($cancelled->totalReceivables, $cancelled->totalPayables);
    }

    public function test_an_inactive_member_is_not_counted_as_active(): void
    {
        [, $housing, $members] = $this->household(2);
        $members[1]->forceFill(['status' => MemberStatus::Inactive])->save();

        $this->assertSame(1, app(FinancialSummaryService::class)->overview($housing)->activeMemberCount);
    }
}
