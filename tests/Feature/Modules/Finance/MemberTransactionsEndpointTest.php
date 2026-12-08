<?php

namespace Tests\Feature\Modules\Finance;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Modules\Finance\Concerns\CreatesScenarioA;
use Tests\TestCase;

class MemberTransactionsEndpointTest extends TestCase
{
    use CreatesScenarioA;
    use RefreshDatabase;

    public function test_history_is_filtered_sorted_and_paginated(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $member = $members[0];

        $january = $this->makePurchase($housing, $member, $category, '10.00', [[
            'name' => 'January item',
            'total' => '10.00',
            'shares' => [$member->id => '10.00'],
        ]], [$member->id => '10.00']);
        $january->forceFill(['purchased_at' => '2026-01-15 08:00:00', 'title' => 'January purchase'])->save();
        $this->confirmPurchase($january)->assertOk();

        $june = $this->makePurchase($housing, $member, $category, '20.00', [[
            'name' => 'June item',
            'total' => '20.00',
            'shares' => [$member->id => '20.00'],
        ]], [$member->id => '20.00']);
        $june->forceFill(['purchased_at' => '2026-06-15 08:00:00', 'title' => 'June purchase'])->save();
        $this->confirmPurchase($june)->assertOk();

        $all = $this->getJson('/api/v1/members/'.$member->id.'/transactions');
        $this->assertSuccessEnvelope($all);
        $this->assertPaginationMeta($all);
        $this->assertSame('Transactions retrieved.', $all->json('message'));
        $this->assertSame(4, $all->json('meta.total'));
        $dates = array_column($all->json('data'), 'date');
        $sorted = $dates;
        rsort($sorted);
        $this->assertSame($sorted, $dates);
        $this->assertStringStartsWith('2026-06-15', $dates[0]);
        $this->assertStringStartsWith('2026-01-15', $dates[array_key_last($dates)]);

        $contributions = $this->getJson('/api/v1/members/'.$member->id.'/transactions?type=contribution');
        $this->assertSame(2, $contributions->json('meta.total'));
        $this->assertSame(['contribution', 'contribution'], array_column($contributions->json('data'), 'type'));
        $this->assertSame('June purchase', $contributions->json('data.0.purchase_title'));
        $this->assertSame('20.00', $contributions->json('data.0.amount'));

        $consumption = $this->getJson('/api/v1/members/'.$member->id.'/transactions?type=consumption');
        $this->assertSame(2, $consumption->json('meta.total'));
        $this->assertSame('consumption', $consumption->json('data.0.type'));
        $this->assertSame('June item', $consumption->json('data.0.product_name'));
        $this->assertSame('20.00', $consumption->json('data.0.amount'));
        $this->assertSame($june->id, $consumption->json('data.0.purchase_id'));

        $settlements = $this->getJson('/api/v1/members/'.$member->id.'/transactions?type=settlement');
        $this->assertSame(0, $settlements->json('meta.total'));
        $this->assertSame([], $settlements->json('data'));

        $ranged = $this->getJson('/api/v1/members/'.$member->id.'/transactions?from=2026-06-01&to=2026-06-30');
        $this->assertSame(2, $ranged->json('meta.total'));
        foreach ($ranged->json('data') as $row) {
            $this->assertStringStartsWith('2026-06-15', $row['date']);
        }

        $page = $this->getJson('/api/v1/members/'.$member->id.'/transactions?per_page=1');
        $this->assertSame(1, $page->json('meta.per_page'));
        $this->assertSame(4, $page->json('meta.total'));
        $this->assertSame(4, $page->json('meta.last_page'));
        $this->assertCount(1, $page->json('data'));
    }

    public function test_a_member_from_another_housing_is_not_found(): void
    {
        $this->household(1);
        [, , $other] = $this->makeAdminHousing(['name' => 'Other']);

        $response = $this->getJson('/api/v1/members/'.$other->id.'/transactions');

        $this->assertErrorEnvelope($response, 404, 'NOT_FOUND');
    }

    public function test_an_unknown_type_is_rejected(): void
    {
        [, , $members] = $this->household(1);

        $response = $this->getJson('/api/v1/members/'.$members[0]->id.'/transactions?type=refund');

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
    }
}
