<?php

namespace Tests\Feature\Modules\Purchases\Concerns;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use App\Shared\Enums\HousingRole;
use App\Shared\Support\Money;
use Laravel\Sanctum\Sanctum;

trait BuildsAllocationExamples
{
    /**
     * @return array{0: User, 1: Housing, 2: list<HousingMember>, 3: Category}
     */
    protected function household(int $count): array
    {
        [$user, $housing, $first] = $this->makeAdminHousing(['name' => 'M1']);
        $members = [$first];

        for ($index = 2; $index <= $count; $index++) {
            [, $member] = $this->makeHousingMember($housing, HousingRole::Member, ['name' => 'M'.$index]);
            $members[] = $member;
        }

        $category = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'General',
        ]);
        Sanctum::actingAs($user);

        return [$user, $housing, $members, $category];
    }

    /**
     * @param  list<array{name: string, total: string, shares: array<int, string>}>  $items
     * @param  array<int, string>  $payments
     */
    protected function makePurchase(Housing $housing, HousingMember $author, Category $category, string $total, array $items, array $payments): Purchase
    {
        $purchase = Purchase::factory()->create([
            'housing_id' => $housing->id,
            'created_by' => $author->id,
            'total_amount' => $total,
            'title' => 'Allocation purchase',
            'purchased_at' => '2026-12-01 10:00:00',
        ]);

        foreach ($items as $spec) {
            $item = PurchaseItem::factory()->create([
                'purchase_id' => $purchase->id,
                'category_id' => $category->id,
                'product_name' => $spec['name'],
                'quantity' => '1.000',
                'unit_price' => $spec['total'],
            ]);

            foreach ($spec['shares'] as $memberId => $share) {
                PurchaseItemParticipant::factory()->create([
                    'purchase_item_id' => $item->id,
                    'member_id' => $memberId,
                    'share_amount' => $share,
                ]);
            }
        }

        foreach ($payments as $memberId => $amount) {
            PurchasePayment::factory()->create([
                'purchase_id' => $purchase->id,
                'member_id' => $memberId,
                'amount' => $amount,
            ]);
        }

        return $purchase;
    }

    protected function confirmPurchase(Purchase $purchase): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/purchases/'.$purchase->id.'/confirm');
    }

    /**
     * @return list<array{debtor: int, creditor: int, amount: string}>
     */
    protected function allocationRows(Purchase $purchase): array
    {
        return PurchaseDebtAllocation::query()
            ->where('purchase_id', $purchase->id)
            ->orderBy('id')
            ->get()
            ->map(fn (PurchaseDebtAllocation $row): array => [
                'debtor' => $row->debtor_member_id,
                'creditor' => $row->creditor_member_id,
                'amount' => (string) $row->amount,
            ])
            ->all();
    }

    protected function assertLedgerInvariant(Purchase $purchase): void
    {
        $purchase->refresh();
        $rows = PurchaseDebtAllocation::query()->with(['debtor', 'creditor'])->where('purchase_id', $purchase->id)->get();

        $this->assertSame(
            0,
            PurchaseDebtAllocation::query()->whereColumn('debtor_member_id', 'creditor_member_id')->count()
        );

        $recorded = Money::zero();

        foreach ($rows as $row) {
            $this->assertNotSame($row->debtor_member_id, $row->creditor_member_id);
            $this->assertSame($purchase->housing_id, $row->housing_id);
            $this->assertSame($purchase->housing_id, $row->debtor->housing_id);
            $this->assertSame($purchase->housing_id, $row->creditor->housing_id);
            $this->assertSame($purchase->id, $row->purchase_id);
            $recorded = $recorded->plus(Money::of((string) $row->amount));
        }

        $paid = [];
        foreach (PurchasePayment::query()->where('purchase_id', $purchase->id)->get() as $payment) {
            $paid[$payment->member_id] = ($paid[$payment->member_id] ?? Money::zero())->plus(Money::of((string) $payment->amount));
        }

        $consumed = [];
        $participants = PurchaseItemParticipant::query()
            ->whereIn('purchase_item_id', $purchase->items()->pluck('id'))
            ->get();

        foreach ($participants as $participant) {
            $consumed[$participant->member_id] = ($consumed[$participant->member_id] ?? Money::zero())
                ->plus(Money::of((string) $participant->share_amount));
        }

        $positive = Money::zero();
        $negative = Money::zero();
        $all = Money::zero();
        $memberIds = array_unique(array_merge(array_keys($paid), array_keys($consumed)));

        foreach ($memberIds as $memberId) {
            $net = ($paid[$memberId] ?? Money::zero())->minus($consumed[$memberId] ?? Money::zero());
            $all = $all->plus($net);

            if ($net->isPositive()) {
                $positive = $positive->plus($net);
            } elseif ($net->isNegative()) {
                $negative = $negative->plus(Money::of(ltrim($net->amount(), '-')));
            }
        }

        $this->assertSame(0, Money::compare($positive, $negative));
        $this->assertSame(0, Money::compare($positive, $recorded));
        $this->assertSame(0, Money::compare($all, Money::zero()));
    }
}
