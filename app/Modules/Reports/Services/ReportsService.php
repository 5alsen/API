<?php

namespace App\Modules\Reports\Services;

use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Support\AggregateAmount;
use App\Modules\Finance\Support\ConfirmedPurchases;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Enums\PurchaseStatus;
use App\Modules\Reports\Data\CategoriesData;
use App\Modules\Reports\Data\CategoryRow;
use App\Modules\Reports\Data\ExpensesData;
use App\Modules\Reports\Data\MemberRow;
use App\Modules\Reports\Data\MembersData;
use App\Modules\Reports\Data\ReportsOverviewData;
use App\Modules\Reports\Data\TimeSeriesData;
use App\Modules\Reports\Data\TimeSeriesPoint;
use App\Modules\Reports\Support\LargestRemainderPercentages;
use App\Modules\Reports\Support\ReportWindow;
use App\Shared\Enums\MemberStatus;
use App\Shared\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportsService
{
    public function __construct(
        private readonly BalanceCalculationService $balances,
        private readonly DebtCalculationService $debts,
    ) {}

    public function overview(Housing $housing, ?string $from, ?string $to): ReportsOverviewData
    {
        $window = ReportWindow::make(false, $from, $to);
        $purchases = $this->purchaseTotals($housing, $window);
        $activity = $this->balances->activityTotals($housing, $window->fromDate(), $window->toDate());
        $members = $this->housingMembers($housing);
        $categories = $this->categoryRows($housing, $window);
        $snapshot = $this->debts->outstandingSnapshot($housing);
        $active = $this->activeCount($members);
        $topCategory = $categories[0] ?? null;

        return new ReportsOverviewData(
            $window->toArray(),
            $purchases['count'],
            $purchases['total'],
            $this->average($purchases['total'], $purchases['count']),
            $active,
            $this->topMember($members, $activity['paid']),
            $this->topMember($members, $activity['consumed']),
            $this->average($purchases['total'], $active),
            count($categories),
            $topCategory === null ? null : [
                'id' => $topCategory->id,
                'name' => $topCategory->name,
                'amount' => $topCategory->amount,
                'percentage' => $topCategory->percentage,
            ],
            $snapshot['outstanding']->amount(),
            $snapshot['outstanding']->amount(),
            $snapshot['settlements']->amount(),
        );
    }

    public function expenses(Housing $housing, ?string $from, ?string $to, string $group, string $status): ExpensesData
    {
        $window = ReportWindow::make(false, $from, $to);
        $rows = $this->purchaseRows($housing, $window);
        $counts = ['draft_count' => 0, 'confirmed_count' => 0, 'cancelled_count' => 0];
        $buckets = [];
        $total = Money::zero();

        foreach ($rows as $row) {
            $counts[$row->status.'_count']++;

            if (! $this->includedInExpenses($row->status, $status)) {
                continue;
            }

            $amount = AggregateAmount::money($row->total_amount);
            $total = $total->plus($amount);
            $key = $this->bucketKey($group, (string) $row->purchased_at);
            $buckets[$key] = ($buckets[$key] ?? Money::zero())->plus($amount);
        }

        ksort($buckets);
        $label = match ($group) {
            'week' => 'week',
            'day' => 'day',
            default => 'month',
        };

        $points = [];

        foreach ($buckets as $key => $amount) {
            $points[] = [
                $label => $key,
                'amount' => $amount->amount(),
            ];
        }

        return new ExpensesData($window->toArray(), $total->amount(), $counts, $group, $points);
    }

    public function categories(Housing $housing, ?string $from, ?string $to): CategoriesData
    {
        $window = ReportWindow::make(false, $from, $to);
        $rows = $this->categoryRows($housing, $window);
        $total = Money::zero();

        foreach ($rows as $row) {
            $total = $total->plus(Money::of($row->amount));
        }

        return new CategoriesData($window->toArray(), $total->amount(), $rows);
    }

    public function members(Housing $housing, ?string $from, ?string $to): MembersData
    {
        $window = ReportWindow::make(false, $from, $to);
        $activity = $this->balances->activityTotals($housing, $window->fromDate(), $window->toDate());
        $payerCounts = $this->countsByMember($housing, $window, 'paid');
        $itemCounts = $this->countsByMember($housing, $window, 'consumed');
        $rows = [];

        foreach ($this->housingMembers($housing) as $member) {
            $paid = $activity['paid'][$member->id] ?? '0.00';
            $consumed = $activity['consumed'][$member->id] ?? '0.00';
            $rows[] = new MemberRow(
                $member->id,
                $member->display_name,
                $member->status->value,
                $paid,
                $consumed,
                Money::of($paid)->minus(Money::of($consumed))->amount(),
                $payerCounts[$member->id] ?? 0,
                $itemCounts[$member->id] ?? 0,
            );
        }

        usort($rows, function (MemberRow $left, MemberRow $right): int {
            $byPaid = Money::compare($right->totalPaid, $left->totalPaid);

            return $byPaid !== 0 ? $byPaid : $left->id <=> $right->id;
        });

        return new MembersData($window->toArray(), $rows);
    }

    public function daily(Housing $housing, ?string $from, ?string $to): TimeSeriesData
    {
        return $this->series($housing, $from, $to, 'day');
    }

    public function weekly(Housing $housing, ?string $from, ?string $to): TimeSeriesData
    {
        return $this->series($housing, $from, $to, 'week');
    }

    public function monthly(Housing $housing, ?string $from, ?string $to): TimeSeriesData
    {
        return $this->series($housing, $from, $to, 'month');
    }

    private function series(Housing $housing, ?string $from, ?string $to, string $grouping): TimeSeriesData
    {
        $window = ReportWindow::make(true, $from, $to);
        $amounts = [];
        $counts = [];
        $earliest = null;

        foreach ($this->confirmedPurchaseRows($housing, $window) as $row) {
            $day = Carbon::parse((string) $row->purchased_at)->toDateString();
            $earliest = $earliest === null || $day < $earliest ? $day : $earliest;
            $key = $this->bucketKey($grouping, (string) $row->purchased_at);
            $amounts[$key] = ($amounts[$key] ?? Money::zero())->plus(AggregateAmount::money($row->total_amount));
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return new TimeSeriesData(
            $window->toArray(),
            $grouping,
            $this->fill($grouping, $window, $amounts, $counts, $earliest),
        );
    }

    /**
     * @param  array<string, Money>  $amounts
     * @param  array<string, int>  $counts
     * @return list<TimeSeriesPoint>
     */
    private function fill(string $grouping, ReportWindow $window, array $amounts, array $counts, ?string $earliest): array
    {
        $end = ($window->to ?? Carbon::today()->endOfDay())->copy()->startOfDay();
        $start = $window->from?->copy()->startOfDay()
            ?? ($earliest !== null ? Carbon::parse($earliest)->startOfDay() : $end->copy());

        if ($grouping === 'week') {
            $start = $start->copy()->startOfWeek(Carbon::MONDAY);
            $end = $end->copy()->startOfWeek(Carbon::MONDAY);
        } elseif ($grouping === 'month') {
            $start = $start->copy()->startOfMonth();
            $end = $end->copy()->startOfMonth();
        }

        $points = [];

        for ($cursor = $start->copy(); $cursor->lessThanOrEqualTo($end); $this->advance($cursor, $grouping)) {
            $key = $grouping === 'month' ? $cursor->format('Y-m') : $cursor->toDateString();
            $points[] = new TimeSeriesPoint(
                $key,
                isset($amounts[$key]) ? $amounts[$key]->amount() : '0.00',
                $counts[$key] ?? 0,
            );
        }

        return $points;
    }

    private function advance(Carbon $cursor, string $grouping): void
    {
        match ($grouping) {
            'week' => $cursor->addWeek(),
            'month' => $cursor->addMonth(),
            default => $cursor->addDay(),
        };
    }

    /**
     * @return array{count: int, total: string}
     */
    private function purchaseTotals(Housing $housing, ReportWindow $window): array
    {
        $query = DB::table('purchases');
        ConfirmedPurchases::constrain($query, $housing, $window->fromDate(), $window->toDate());
        $row = $query->selectRaw('COUNT(*) as confirmed_count, SUM(purchases.total_amount) as total_expenses')->first();

        return [
            'count' => (int) $row->confirmed_count,
            'total' => AggregateAmount::money($row->total_expenses ?? null)->amount(),
        ];
    }

    /**
     * @return list<CategoryRow>
     */
    private function categoryRows(Housing $housing, ReportWindow $window): array
    {
        $query = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->join('categories', 'categories.id', '=', 'purchase_items.category_id');
        ConfirmedPurchases::constrain($query, $housing, $window->fromDate(), $window->toDate());

        $raw = $query
            ->selectRaw('categories.id as id, categories.name as name, SUM(purchase_items.total_price) as amount, COUNT(DISTINCT purchases.id) as purchase_count, COUNT(purchase_items.id) as item_count')
            ->groupBy('categories.id', 'categories.name')
            ->get();

        $amounts = [];

        foreach ($raw as $row) {
            $amounts[(int) $row->id] = AggregateAmount::money($row->amount)->amount();
        }

        $percentages = LargestRemainderPercentages::of($amounts);
        $rows = [];

        foreach ($raw as $row) {
            $id = (int) $row->id;
            $rows[] = new CategoryRow(
                $id,
                (string) $row->name,
                $amounts[$id],
                $percentages[$id],
                (int) $row->purchase_count,
                (int) $row->item_count,
            );
        }

        usort($rows, function (CategoryRow $left, CategoryRow $right): int {
            $byAmount = Money::compare($right->amount, $left->amount);

            return $byAmount !== 0 ? $byAmount : $left->id <=> $right->id;
        });

        return $rows;
    }

    /**
     * @return Collection<int, object>
     */
    private function purchaseRows(Housing $housing, ReportWindow $window): Collection
    {
        $query = DB::table('purchases')->where('purchases.housing_id', $housing->id);
        $this->constrainDates($query, $window);

        return $query->get(['status', 'purchased_at', 'total_amount']);
    }

    /**
     * @return Collection<int, object>
     */
    private function confirmedPurchaseRows(Housing $housing, ReportWindow $window): Collection
    {
        $query = DB::table('purchases');
        ConfirmedPurchases::constrain($query, $housing, $window->fromDate(), $window->toDate());

        return $query->get(['purchases.purchased_at', 'purchases.total_amount']);
    }

    /**
     * @return array<int, int>
     */
    private function countsByMember(Housing $housing, ReportWindow $window, string $kind): array
    {
        if ($kind === 'paid') {
            $query = DB::table('purchase_payments')
                ->join('purchases', 'purchases.id', '=', 'purchase_payments.purchase_id')
                ->selectRaw('purchase_payments.member_id as member_id, COUNT(DISTINCT purchase_payments.purchase_id) as total')
                ->groupBy('purchase_payments.member_id');
        } else {
            $query = DB::table('purchase_item_participants')
                ->join('purchase_items', 'purchase_items.id', '=', 'purchase_item_participants.purchase_item_id')
                ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
                ->selectRaw('purchase_item_participants.member_id as member_id, COUNT(purchase_item_participants.id) as total')
                ->groupBy('purchase_item_participants.member_id');
        }

        ConfirmedPurchases::constrain($query, $housing, $window->fromDate(), $window->toDate());
        $counts = [];

        foreach ($query->get() as $row) {
            $counts[(int) $row->member_id] = (int) $row->total;
        }

        return $counts;
    }

    /**
     * @return Collection<int, HousingMember>
     */
    private function housingMembers(Housing $housing): Collection
    {
        return HousingMember::query()
            ->where('housing_id', $housing->id)
            ->orderBy('id')
            ->get(['id', 'display_name', 'status']);
    }

    /**
     * @param  Collection<int, HousingMember>  $members
     */
    private function activeCount(Collection $members): int
    {
        return $members->filter(fn (HousingMember $member): bool => $member->status === MemberStatus::Active)->count();
    }

    /**
     * @param  Collection<int, HousingMember>  $members
     * @param  array<int, string>  $amounts
     * @return array{id: int, display_name: string, amount: string}|null
     */
    private function topMember(Collection $members, array $amounts): ?array
    {
        $best = null;

        foreach ($members as $member) {
            $amount = $amounts[$member->id] ?? '0.00';

            if (Money::compare($amount, '0.00') !== 1) {
                continue;
            }

            $wins = $best === null
                || Money::compare($amount, $best['amount']) === 1
                || (Money::compare($amount, $best['amount']) === 0 && $member->id < $best['id']);

            if ($wins) {
                $best = [
                    'id' => $member->id,
                    'display_name' => $member->display_name,
                    'amount' => $amount,
                ];
            }
        }

        return $best;
    }

    private function bucketKey(string $grouping, string $purchasedAt): string
    {
        $date = Carbon::parse($purchasedAt);

        return match ($grouping) {
            'day' => $date->toDateString(),
            'week' => $date->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
            default => $date->format('Y-m'),
        };
    }

    private function includedInExpenses(string $status, string $filter): bool
    {
        if ($status === PurchaseStatus::Cancelled->value) {
            return false;
        }

        if ($filter === 'all') {
            return true;
        }

        return $status === $filter;
    }

    private function average(string $amount, int $count): string
    {
        if ($count === 0) {
            return '0.00';
        }

        return Money::of(bcdiv($amount, (string) $count, 6))->amount();
    }

    private function constrainDates(\Illuminate\Database\Query\Builder $query, ReportWindow $window): void
    {
        if ($window->from !== null) {
            $query->where('purchases.purchased_at', '>=', $window->from->toDateTimeString());
        }

        if ($window->to !== null) {
            $query->where('purchases.purchased_at', '<=', $window->to->toDateTimeString());
        }
    }
}
