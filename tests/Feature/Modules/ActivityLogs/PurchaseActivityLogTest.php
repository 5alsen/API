<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\Feature\Modules\Purchases\Concerns\BuildsAllocationExamples;
use Tests\Feature\Modules\Purchases\Concerns\InteractsWithPurchases;
use Tests\TestCase;

class PurchaseActivityLogTest extends TestCase
{
    use BuildsAllocationExamples;
    use InteractsWithHousing;
    use InteractsWithPurchases;
    use RefreshDatabase;

    public function test_create_and_update_each_write_one_row(): void
    {
        [$user, , $member] = $this->makeAdminHousing();
        Sanctum::actingAs($user);

        $created = $this->postJson('/api/v1/purchases', $this->purchasePayload(['title' => 'شرا السوق']));
        $this->assertSuccessEnvelope($created, 201);

        $this->assertSame(1, ActivityLog::query()->count());
        $row = ActivityLog::query()->first();
        $this->assertSame('purchase.created', $row->action->value);
        $this->assertSame('Purchase', $row->entity_type);
        $this->assertSame($created->json('data.id'), $row->entity_id);
        $this->assertSame($member->id, $row->member_id);
        $this->assertSame('شرا السوق', $row->new_values['title']);
        $this->assertSame(__('messages.activity_purchase_created', ['title' => 'شرا السوق']), $row->description);

        $updated = $this->putJson('/api/v1/purchases/'.$created->json('data.id'), $this->purchasePayload([
            'title' => 'Updated title',
            'notes' => null,
        ]));
        $this->assertSuccessEnvelope($updated);

        $this->assertSame(1, ActivityLog::query()->where('action', 'purchase.updated')->count());
        $update = ActivityLog::query()->where('action', 'purchase.updated')->first();
        $this->assertSame('شرا السوق', $update->old_values['title']);
        $this->assertSame('Updated title', $update->new_values['title']);
        $this->assertNull($update->new_values['notes']);
    }

    public function test_confirm_writes_one_row_visible_on_the_log_endpoint(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $member = $members[0];
        $purchase = $this->makePurchase($housing, $member, $category, '300.00', [[
            'name' => 'Groceries',
            'total' => '300.00',
            'shares' => [$member->id => '300.00'],
        ]], [$member->id => '300.00']);
        $purchase->forceFill(['title' => 'شرا السوق'])->save();

        $response = $this->confirmPurchase($purchase);
        $this->assertSuccessEnvelope($response);

        $this->assertSame(1, ActivityLog::query()->count());
        $row = ActivityLog::query()->first();
        $this->assertSame('purchase.confirmed', $row->action->value);
        $this->assertSame('draft', $row->old_values['status']);
        $this->assertSame('confirmed', $row->new_values['status']);
        $this->assertSame('300.00', $row->new_values['total_amount']);
        $this->assertSame(__('messages.activity_purchase_confirmed', ['title' => 'شرا السوق']), $row->description);

        $shown = $this->getJson('/api/v1/activity-logs/'.$row->id);
        $this->assertSuccessEnvelope($shown);
        $shown->assertJsonPath('data.action.value', 'purchase.confirmed');
        $shown->assertJsonPath('data.action.label', __('enums.activity_action.purchase.confirmed'));
        $shown->assertJsonPath('data.entity_type', 'Purchase');
        $shown->assertJsonPath('data.entity_id', $purchase->id);
        $shown->assertJsonPath('data.actor.id', $member->id);
        $shown->assertJsonPath('data.actor.display_name', $member->display_name);
        $shown->assertJsonPath('data.new_values.total_amount', '300.00');
        $shown->assertJsonPath('data.description', $row->description);
    }

    public function test_cancel_writes_one_row(): void
    {
        [, $housing, $members, $category] = $this->household(1);
        $member = $members[0];
        $purchase = $this->makePurchase($housing, $member, $category, '15.00', [[
            'name' => 'Solo',
            'total' => '15.00',
            'shares' => [$member->id => '15.00'],
        ]], [$member->id => '15.00']);

        $this->assertSuccessEnvelope($this->confirmPurchase($purchase));
        $cancelled = $this->postJson('/api/v1/purchases/'.$purchase->id.'/cancel', [
            'cancellation_reason' => 'Bought by mistake',
        ]);
        $this->assertSuccessEnvelope($cancelled);

        $this->assertSame(1, ActivityLog::query()->where('action', 'purchase.cancelled')->count());
        $row = ActivityLog::query()->where('action', 'purchase.cancelled')->first();
        $this->assertSame('Bought by mistake', $row->new_values['cancellation_reason']);
        $this->assertSame('cancelled', $row->new_values['status']);
    }
}
