<?php

namespace App\Modules\Reports\Data;

readonly class ReportsOverviewData
{
    /**
     * @param  array{from: ?string, to: ?string}  $period
     * @param  array{id: int, display_name: string, amount: string}|null  $topContributor
     * @param  array{id: int, display_name: string, amount: string}|null  $topConsumer
     * @param  array{id: int, name: string, amount: string, percentage: string}|null  $topCategory
     */
    public function __construct(
        public array $period,
        public int $purchaseCount,
        public string $totalExpenses,
        public string $averagePerPurchase,
        public int $activeCount,
        public ?array $topContributor,
        public ?array $topConsumer,
        public string $averageConsumptionPerMember,
        public int $totalCategoriesUsed,
        public ?array $topCategory,
        public string $totalReceivables,
        public string $totalPayables,
        public string $totalConfirmedSettlements,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'period' => $this->period,
            'purchases' => [
                'count' => $this->purchaseCount,
                'total_expenses' => $this->totalExpenses,
                'average_per_purchase' => $this->averagePerPurchase,
            ],
            'members' => [
                'active_count' => $this->activeCount,
                'top_contributor' => $this->topContributor,
                'top_consumer' => $this->topConsumer,
                'average_consumption_per_member' => $this->averageConsumptionPerMember,
            ],
            'categories' => [
                'total_categories_used' => $this->totalCategoriesUsed,
                'top_category' => $this->topCategory,
            ],
            'finance' => [
                'total_receivables' => $this->totalReceivables,
                'total_payables' => $this->totalPayables,
                'total_confirmed_settlements' => $this->totalConfirmedSettlements,
            ],
        ];
    }
}
