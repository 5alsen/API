<?php

namespace Tests\Feature\Modules\Reports;

use App\Modules\Categories\Models\Category;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Models\PurchasePayment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

#[Group('performance')]
class ReportsPerformanceTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    /**
     * Seed 500 confirmed purchases, then time every report.
     * Skipped unless requested: php artisan test --group=performance
     */
    public function test_report_endpoints_stay_inside_the_budget(): void
    {
        if (! $this->performanceRequested()) {
            $this->markTestSkipped('php artisan test --group=performance');
        }

        [$user, $housing, $member] = $this->makeAdminHousing(['name' => 'Perf']);
        $category = Category::factory()->create(['housing_id' => $housing->id, 'name' => 'Perf']);
        \Laravel\Sanctum\Sanctum::actingAs($user);

        for ($index = 0; $index < 500; $index++) {
            $purchase = Purchase::factory()->create([
                'housing_id' => $housing->id,
                'created_by' => $member->id,
                'title' => 'Purchase '.$index,
                'total_amount' => '10.00',
                'status' => 'confirmed',
                'confirmed_by' => $member->id,
                'confirmed_at' => now(),
                'purchased_at' => '2026-06-01 12:00:00',
            ]);
            $item = PurchaseItem::factory()->create([
                'purchase_id' => $purchase->id,
                'category_id' => $category->id,
                'product_name' => 'Item',
                'quantity' => '1.000',
                'unit_price' => '10.00',
            ]);
            PurchaseItemParticipant::factory()->create([
                'purchase_item_id' => $item->id,
                'member_id' => $member->id,
                'share_amount' => '10.00',
            ]);
            PurchasePayment::factory()->create([
                'purchase_id' => $purchase->id,
                'member_id' => $member->id,
                'amount' => '10.00',
            ]);
        }

        foreach ([
            '/api/v1/reports/overview',
            '/api/v1/reports/expenses?from=2026-06-01&to=2026-06-30',
            '/api/v1/reports/categories',
            '/api/v1/reports/members',
            '/api/v1/reports/daily?from=2026-06-01&to=2026-06-30',
            '/api/v1/reports/weekly?from=2026-06-01&to=2026-06-30',
            '/api/v1/reports/monthly?from=2026-06-01&to=2026-06-30',
        ] as $uri) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $started = hrtime(true);
            $response = $this->getJson($uri);
            $elapsed = (hrtime(true) - $started) / 1_000_000;
            $response->assertOk();
            $this->assertLessThanOrEqual(8, count(DB::getQueryLog()), $uri.' ran too many queries');
            $this->assertLessThan(300, $elapsed, $uri.' took '.$elapsed.'ms');
        }
    }

    private function performanceRequested(): bool
    {
        foreach ($_SERVER['argv'] ?? [] as $argument) {
            if ($argument === '--group=performance' || $argument === 'performance') {
                return true;
            }

            if (str_starts_with((string) $argument, '--group=') && str_contains((string) $argument, 'performance')) {
                return true;
            }
        }

        return false;
    }
}
