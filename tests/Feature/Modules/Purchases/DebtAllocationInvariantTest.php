<?php

namespace Tests\Feature\Modules\Purchases;

use App\Modules\Purchases\Models\Purchase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class DebtAllocationInvariantTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_every_worked_example_balances(): void
    {
        foreach ([
            $this->exampleOne(),
            $this->exampleTwo(),
            $this->exampleThree(),
            $this->exampleFour(),
            $this->exampleFive(),
        ] as $purchase) {
            $this->assertLedgerInvariant($purchase);
        }
    }

    private function exampleOne(): Purchase
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [[
            'name' => 'Groceries', 'total' => '300.00',
            'shares' => [$m1->id => '100.00', $m2->id => '100.00', $m4->id => '100.00'],
        ]], [$m1->id => '100.00', $m2->id => '150.00', $m3->id => '50.00']);
        $this->confirmPurchase($purchase)->assertOk();

        return $purchase;
    }

    private function exampleTwo(): Purchase
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [
            ['name' => 'Meal', 'total' => '100.00', 'shares' => [$m1->id => '50.00', $m2->id => '50.00']],
            ['name' => 'Drinks', 'total' => '100.00', 'shares' => [$m2->id => '50.00', $m3->id => '50.00']],
            ['name' => 'Sweets', 'total' => '100.00', 'shares' => [$m1->id => '33.34', $m2->id => '33.33', $m4->id => '33.33']],
        ], [$m1->id => '100.00', $m2->id => '150.00', $m3->id => '50.00']);
        $this->confirmPurchase($purchase)->assertOk();

        return $purchase;
    }

    private function exampleThree(): Purchase
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '200.00', [[
            'name' => 'Supplies', 'total' => '200.00', 'shares' => [$m3->id => '100.00', $m4->id => '100.00'],
        ]], [$m1->id => '100.00', $m2->id => '100.00']);
        $this->confirmPurchase($purchase)->assertOk();

        return $purchase;
    }

    private function exampleFour(): Purchase
    {
        [, $housing, $members, $category] = $this->household(4);
        [$m1, $m2, $m3, $m4] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '300.00', [[
            'name' => 'Equipment', 'total' => '300.00', 'shares' => [$m4->id => '300.00'],
        ]], [$m1->id => '100.00', $m2->id => '50.00', $m3->id => '150.00']);
        $this->confirmPurchase($purchase)->assertOk();

        return $purchase;
    }

    private function exampleFive(): Purchase
    {
        [, $housing, $members, $category] = $this->household(3);
        [$m1, $m2, $m3] = $members;
        $purchase = $this->makePurchase($housing, $m1, $category, '100.00', [[
            'name' => 'Shared', 'total' => '100.00',
            'shares' => [$m1->id => '33.34', $m2->id => '33.33', $m3->id => '33.33'],
        ]], [$m1->id => '33.34', $m2->id => '33.33', $m3->id => '33.33']);
        $this->confirmPurchase($purchase)->assertOk();

        return $purchase;
    }
}
