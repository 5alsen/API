<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\Purchases\Models\PurchaseDebtAllocation;
use App\Modules\Purchases\Services\DebtAllocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\TestCase;

class ActivityLogTransactionRollbackTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_a_failed_confirmation_rolls_the_activity_log_back_with_the_purchase(): void
    {
        $this->mock(DebtAllocationService::class, function ($mock): void {
            $mock->shouldReceive('allocateForPurchase')->once()->andThrow(new RuntimeException('Allocation failed.'));
        });

        [, $housing, $members, $category] = $this->household(1);
        $member = $members[0];
        $purchase = $this->makePurchase($housing, $member, $category, '15.00', [[
            'name' => 'Solo',
            'total' => '15.00',
            'shares' => [$member->id => '15.00'],
        ]], [$member->id => '15.00']);

        $response = $this->confirmPurchase($purchase);

        $this->assertErrorEnvelope($response, 500, 'SERVER_ERROR');
        $fresh = $purchase->fresh();
        $this->assertSame('draft', $fresh->status->value);
        $this->assertNull($fresh->confirmed_by);
        $this->assertNull($fresh->confirmed_at);
        $this->assertSame(0, PurchaseDebtAllocation::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }
}
