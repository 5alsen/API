<?php

namespace Tests\Unit\Modules\Finance;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Shared\Enums\MemberStatus;
use App\Shared\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Finance\Concerns\ConfirmsPurchases;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class BalanceCalculationServiceTest extends TestCase
{
    use BuildsAllocationExamples;
    use ConfirmsPurchases;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_members_with_no_confirmed_purchases_are_zero(): void
    {
        [, $housing, $members] = $this->household(3);
        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing);

        $this->assertCount(3, $balances);
        $this->assertSame(
            [$members[0]->id, $members[1]->id, $members[2]->id],
            $balances->map(fn ($balance) => $balance->memberId)->all()
        );

        foreach ($balances as $balance) {
            $this->assertSame('0.00', $balance->totalPaid);
            $this->assertSame('0.00', $balance->totalConsumed);
            $this->assertSame('0.00', $balance->netBalance);
            $this->assertIsString($balance->netBalance);
        }

        $this->assertSame('0.00', $this->sumNets($balances));
    }

    public function test_one_contributor_and_one_consumer(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $purchase = $this->makePurchase($housing, $payer, $category, '40.00', [[
            'name' => 'Rice',
            'total' => '40.00',
            'shares' => [$consumer->id => '40.00'],
        ]], [$payer->id => '40.00']);
        $this->confirmLedger($purchase, $payer);

        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing)->keyBy(fn ($balance) => $balance->memberId);

        $this->assertSame('40.00', $balances[$payer->id]->totalPaid);
        $this->assertSame('0.00', $balances[$payer->id]->totalConsumed);
        $this->assertSame('40.00', $balances[$payer->id]->netBalance);
        $this->assertSame('0.00', $balances[$consumer->id]->totalPaid);
        $this->assertSame('40.00', $balances[$consumer->id]->totalConsumed);
        $this->assertSame('-40.00', $balances[$consumer->id]->netBalance);
        $this->assertSame('0.00', $this->sumNets($balances));
        $this->assertMoneyString($balances[$payer->id]->netBalance, true);
        $this->assertMoneyString($balances[$consumer->id]->netBalance, true);
    }

    public function test_a_member_with_no_activity_is_included(): void
    {
        [, $housing, $members, $category] = $this->household(3);
        [$payer, $consumer, $idle] = $members;
        $this->confirmLedger($this->makePurchase($housing, $payer, $category, '10.00', [[
            'name' => 'Tea',
            'total' => '10.00',
            'shares' => [$consumer->id => '10.00'],
        ]], [$payer->id => '10.00']), $payer);

        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing)->keyBy(fn ($balance) => $balance->memberId);

        $this->assertSame('0.00', $balances[$idle->id]->totalPaid);
        $this->assertSame('0.00', $balances[$idle->id]->totalConsumed);
        $this->assertSame('0.00', $balances[$idle->id]->netBalance);
        $this->assertSame($idle->display_name, $balances[$idle->id]->displayName);
        $this->assertSame('0.00', $this->sumNets($balances));
    }

    public function test_draft_and_cancelled_purchases_are_excluded(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $this->makePurchase($housing, $payer, $category, '25.00', [[
            'name' => 'Draft',
            'total' => '25.00',
            'shares' => [$consumer->id => '25.00'],
        ]], [$payer->id => '25.00']);

        $cancelled = $this->confirmLedger($this->makePurchase($housing, $payer, $category, '15.00', [[
            'name' => 'Cancelled',
            'total' => '15.00',
            'shares' => [$consumer->id => '15.00'],
        ]], [$payer->id => '15.00']), $payer);
        $this->assertGreaterThan(0, PurchaseDebtAllocation::query()->where('purchase_id', $cancelled->id)->count());
        $this->cancelLedger($cancelled, $payer);

        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing);

        foreach ($balances as $balance) {
            $this->assertSame('0.00', $balance->totalPaid);
            $this->assertSame('0.00', $balance->totalConsumed);
            $this->assertSame('0.00', $balance->netBalance);
        }

        $this->assertSame('0.00', $this->sumNets($balances));
    }

    public function test_multiple_confirmed_purchases_aggregate(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;

        foreach (['10.00', '5.50'] as $amount) {
            $this->confirmLedger($this->makePurchase($housing, $payer, $category, $amount, [[
                'name' => 'Item '.$amount,
                'total' => $amount,
                'shares' => [$consumer->id => $amount],
            ]], [$payer->id => $amount]), $payer);
        }

        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing)->keyBy(fn ($balance) => $balance->memberId);

        $this->assertSame('15.50', $balances[$payer->id]->totalPaid);
        $this->assertSame('0.00', $balances[$payer->id]->totalConsumed);
        $this->assertSame('15.50', $balances[$payer->id]->netBalance);
        $this->assertSame('0.00', $balances[$consumer->id]->totalPaid);
        $this->assertSame('15.50', $balances[$consumer->id]->totalConsumed);
        $this->assertSame('-15.50', $balances[$consumer->id]->netBalance);
        $this->assertSame('0.00', $this->sumNets($balances));
    }

    public function test_an_inactive_member_is_still_listed(): void
    {
        [, $housing, $members] = $this->household(2);
        $members[1]->forceFill(['status' => MemberStatus::Inactive])->save();

        $balances = app(BalanceCalculationService::class)->balancesForHousing($housing);

        $this->assertCount(2, $balances);
        $this->assertSame('0.00', $this->sumNets($balances));
    }

    public function test_housing_balances_use_three_queries_and_member_balance_uses_two(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$payer, $consumer] = $members;
        $this->confirmLedger($this->makePurchase($housing, $payer, $category, '8.00', [[
            'name' => 'Bread',
            'total' => '8.00',
            'shares' => [$payer->id => '3.00', $consumer->id => '5.00'],
        ]], [$payer->id => '8.00']), $payer);

        $service = app(BalanceCalculationService::class);
        DB::flushQueryLog();
        DB::enableQueryLog();
        $balances = $service->balancesForHousing($housing);
        $this->assertCount(3, DB::getQueryLog());

        DB::flushQueryLog();
        $one = $service->balanceForMember($payer);
        $this->assertCount(2, DB::getQueryLog());
        $this->assertSame('8.00', $one->totalPaid);
        $this->assertSame('3.00', $one->totalConsumed);
        $this->assertSame('5.00', $one->netBalance);
        $this->assertSame('0.00', $this->sumNets($balances));
        $this->assertIsNotFloat($one->netBalance);
    }

    public function test_equal_payer_and_consumer_has_a_zero_net(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $member = $members[0];
        $this->confirmLedger($this->makePurchase($housing, $member, $category, '12.00', [[
            'name' => 'Solo',
            'total' => '12.00',
            'shares' => [$member->id => '12.00'],
        ]], [$member->id => '12.00']), $member);

        $balance = app(BalanceCalculationService::class)->balanceForMember($member);

        $this->assertSame('12.00', $balance->totalPaid);
        $this->assertSame('12.00', $balance->totalConsumed);
        $this->assertSame('0.00', $balance->netBalance);
        $this->assertSame(0, Money::compare($balance->netBalance, '0.00'));
    }
}
