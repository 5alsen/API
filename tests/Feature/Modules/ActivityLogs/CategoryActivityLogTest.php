<?php

namespace Tests\Feature\Modules\ActivityLogs;

use App\Modules\ActivityLogs\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class CategoryActivityLogTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_create_update_and_status_change_each_write_one_row(): void
    {
        [$admin] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $created = $this->postJson('/api/v1/categories', [
            'name' => 'Meals',
            'description' => 'Shared meals',
        ]);
        $this->assertSuccessEnvelope($created, 201);
        $id = $created->json('data.id');

        $this->assertSame(1, ActivityLog::query()->where('action', 'category.created')->count());
        $createdRow = ActivityLog::query()->where('action', 'category.created')->first();
        $this->assertSame('Category', $createdRow->entity_type);
        $this->assertSame($id, $createdRow->entity_id);
        $this->assertSame('Meals', $createdRow->new_values['name']);
        $this->assertTrue($createdRow->new_values['is_active']);

        $updated = $this->putJson('/api/v1/categories/'.$id, [
            'name' => 'Breakfast',
        ]);
        $this->assertSuccessEnvelope($updated);
        $this->assertSame(1, ActivityLog::query()->where('action', 'category.updated')->count());
        $updatedRow = ActivityLog::query()->where('action', 'category.updated')->first();
        $this->assertSame('Meals', $updatedRow->old_values['name']);
        $this->assertSame('Breakfast', $updatedRow->new_values['name']);

        $status = $this->patchJson('/api/v1/categories/'.$id.'/status', [
            'is_active' => false,
        ]);
        $this->assertSuccessEnvelope($status);
        $this->assertSame(1, ActivityLog::query()->where('action', 'category.status_changed')->count());
        $statusRow = ActivityLog::query()->where('action', 'category.status_changed')->first();
        $this->assertTrue($statusRow->old_values['is_active']);
        $this->assertFalse($statusRow->new_values['is_active']);
        $this->assertSame(__('messages.activity_category_status_changed', ['name' => 'Breakfast']), $statusRow->description);
    }
}
