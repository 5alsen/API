<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class DebtAllocationAlgorithmTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_example_1_pairs_one_debtor_with_two_creditors(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [[
            'name' => 'Groceries',
            'total' => '300.00',
            'shares' => [$m1->id => '100.00', $m2->id => '100.00', $m4->id => '100.00'],
        ]], [$m1->id => '100.00', $m2->id => '150.00', $m3->id => '50.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m4->id, 'creditor' => $m2->id, 'amount' => '50.00'],
            ['debtor' => $m4->id, 'creditor' => $m3->id, 'amount' => '50.00'],
        ], $this->allocationRows($purchase));
    }

    public function test_example_2_scenario_a_rounding(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [
            ['name' => 'Meal', 'total' => '100.00', 'shares' => [$m1->id => '50.00', $m2->id => '50.00']],
            ['name' => 'Drinks', 'total' => '100.00', 'shares' => [$m2->id => '50.00', $m3->id => '50.00']],
            ['name' => 'Sweets', 'total' => '100.00', 'shares' => [$m1->id => '33.34', $m2->id => '33.33', $m4->id => '33.33']],
        ], [$m1->id => '100.00', $m2->id => '150.00', $m3->id => '50.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m4->id, 'creditor' => $m1->id, 'amount' => '16.66'],
            ['debtor' => $m4->id, 'creditor' => $m2->id, 'amount' => '16.67'],
        ], $this->allocationRows($purchase));
    }

    public function test_example_3_pairs_debtors_and_creditors_in_id_order(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '200.00', [[
            'name' => 'Supplies',
            'total' => '200.00',
            'shares' => [$m3->id => '100.00', $m4->id => '100.00'],
        ]], [$m1->id => '100.00', $m2->id => '100.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m3->id, 'creditor' => $m1->id, 'amount' => '100.00'],
            ['debtor' => $m4->id, 'creditor' => $m2->id, 'amount' => '100.00'],
        ], $this->allocationRows($purchase));
    }

    public function test_example_4_walks_uneven_creditors(): void
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [[
            'name' => 'Equipment',
            'total' => '300.00',
            'shares' => [$m4->id => '300.00'],
        ]], [$m1->id => '100.00', $m2->id => '50.00', $m3->id => '150.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m4->id, 'creditor' => $m1->id, 'amount' => '100.00'],
            ['debtor' => $m4->id, 'creditor' => $m2->id, 'amount' => '50.00'],
            ['debtor' => $m4->id, 'creditor' => $m3->id, 'amount' => '150.00'],
        ], $this->allocationRows($purchase));
    }

    public function test_example_5_writes_no_rows_when_every_net_is_zero(): void
    {
        [, $housing, $members, $category] = $this->household(3);
        [$m1, $m2, $m3] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '100.00', [[
            'name' => 'Shared',
            'total' => '100.00',
            'shares' => [$m1->id => '33.34', $m2->id => '33.33', $m3->id => '33.33'],
        ]], [$m1->id => '33.34', $m2->id => '33.33', $m3->id => '33.33']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([], $this->allocationRows($purchase));
        $this->assertSame(PurchaseStatus::Confirmed, $purchase->fresh()->status);
        $this->assertSame(0, PurchaseDebtAllocation::query()->where('purchase_id', $purchase->id)->count());
    }

    public function test_one_contributor_and_one_consumer_write_one_row(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '80.00', [[
            'name' => 'Taxi',
            'total' => '80.00',
            'shares' => [$m2->id => '80.00'],
        ]], [$m1->id => '80.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m2->id, 'creditor' => $m1->id, 'amount' => '80.00'],
        ], $this->allocationRows($purchase));
    }

    public function test_a_payer_who_does_not_consume_and_a_consumer_who_does_not_pay(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '25.00', [[
            'name' => 'Snack',
            'total' => '25.00',
            'shares' => [$m2->id => '25.00'],
        ]], [$m1->id => '25.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([
            ['debtor' => $m2->id, 'creditor' => $m1->id, 'amount' => '25.00'],
        ], $this->allocationRows($purchase));
    }

    public function test_a_member_who_pays_exactly_their_share_creates_no_debt(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $m1 = $members[0];
        $purchase = $this->makePurchase($housing, $m1, $category, '40.00', [[
            'name' => 'Solo',
            'total' => '40.00',
            'shares' => [$m1->id => '40.00'],
        ]], [$m1->id => '40.00']);

        $this->confirmPurchase($purchase)->assertOk();

        $this->assertSame([], $this->allocationRows($purchase));
    }

    public function test_allocations_from_two_purchases_stay_on_their_own_purchase(): void
    {
        [, $housing, $members, $category] = $this->household(2);
        [$m1, $m2] = $members;
        $first = $this->makePurchase($housing, $m1, $category, '10.00', [[
            'name' => 'First',
            'total' => '10.00',
            'shares' => [$m2->id => '10.00'],
        ]], [$m1->id => '10.00']);
        $second = $this->makePurchase($housing, $m1, $category, '20.00', [[
            'name' => 'Second',
            'total' => '20.00',
            'shares' => [$m1->id => '20.00'],
        ]], [$m2->id => '20.00']);

        $this->confirmPurchase($first)->assertOk();
        $this->confirmPurchase($second)->assertOk();

        $this->assertSame([
            ['debtor' => $m2->id, 'creditor' => $m1->id, 'amount' => '10.00'],
        ], $this->allocationRows($first));
        $this->assertSame([
            ['debtor' => $m1->id, 'creditor' => $m2->id, 'amount' => '20.00'],
        ], $this->allocationRows($second));
        $this->assertSame(2, PurchaseDebtAllocation::query()->count());
    }
}
