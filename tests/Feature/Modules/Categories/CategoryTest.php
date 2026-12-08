<?php

namespace Tests\Feature\Modules\Categories;

use App\Modules\Categories\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\InteractsWithHousing;
use Tests\TestCase;

class CategoryTest extends TestCase
{
    use InteractsWithHousing;
    use RefreshDatabase;

    public function test_admin_creates_a_category_in_their_housing(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'Meals',
            'description' => 'Shared meals',
        ]);

        $this->assertSuccessEnvelope($response, 201);
        $response->assertJsonPath('data.name', 'Meals');
        $response->assertJsonPath('data.housing_id', $housing->id);
        $response->assertJsonPath('data.is_active', true);
        $this->assertDatabaseHas('categories', [
            'housing_id' => $housing->id,
            'name' => 'Meals',
        ]);
    }

    public function test_non_admin_cannot_create_a_category(): void
    {
        [, $housing] = $this->makeAdminHousing();
        [$member] = $this->makeHousingMember($housing);
        Sanctum::actingAs($member);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'Drinks',
        ]);

        $this->assertErrorEnvelope($response, 403, 'FORBIDDEN');
    }

    public function test_duplicate_name_in_the_same_housing_is_rejected(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Meals',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'Meals',
        ]);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonStructure(['errors' => ['name']]);
        $this->assertIsString($response->json('errors.name.0'));
        $this->assertNotSame('', $response->json('errors.name.0'));
    }

    public function test_duplicate_name_differing_only_by_case_is_rejected(): void
    {
        // SQLite lower() is ASCII-case-insensitive here. Production MySQL must use
        // a case-insensitive collation so the unique (housing_id, name) index agrees.
        [$admin, $housing] = $this->makeAdminHousing();
        Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Meals',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'meals',
        ]);

        $this->assertErrorEnvelope($response, 422, 'VALIDATION_ERROR');
        $response->assertJsonStructure(['errors' => ['name']]);
        $this->assertIsString($response->json('errors.name.0'));
        $this->assertNotSame('', $response->json('errors.name.0'));
    }

    public function test_the_same_name_is_allowed_in_another_housing(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [, $other] = $this->makeAdminHousing();
        Category::factory()->create([
            'housing_id' => $other->id,
            'name' => 'Meals',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/v1/categories', [
            'name' => 'Meals',
        ]);

        $this->assertSuccessEnvelope($response, 201);
        $response->assertJsonPath('data.housing_id', $housing->id);
        $this->assertSame(2, Category::query()->where('name', 'Meals')->count());
    }

    public function test_admin_can_update_a_category_and_a_non_admin_cannot(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Snacks',
        ]);
        Sanctum::actingAs($admin);

        $updated = $this->putJson('/api/v1/categories/'.$category->id, [
            'name' => 'Breakfast',
        ]);

        $this->assertSuccessEnvelope($updated);
        $updated->assertJsonPath('data.name', 'Breakfast');

        [$member] = $this->makeHousingMember($housing);
        Sanctum::actingAs($member);

        $forbidden = $this->putJson('/api/v1/categories/'.$category->id, [
            'name' => 'Blocked',
        ]);

        $this->assertErrorEnvelope($forbidden, 403, 'FORBIDDEN');
        $this->assertSame('Breakfast', $category->fresh()->name);
    }

    public function test_admin_can_deactivate_a_category(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Groceries',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->patchJson('/api/v1/categories/'.$category->id.'/status', [
            'is_active' => false,
        ]);

        $this->assertSuccessEnvelope($response);
        $response->assertJsonPath('data.is_active', false);
        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_unused_category_can_be_deleted(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        $category = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Other',
        ]);
        Sanctum::actingAs($admin);

        $response = $this->deleteJson('/api/v1/categories/'.$category->id);

        $this->assertSuccessEnvelope($response);
        $this->assertHasMessage($response);
        $this->assertNull($response->json('data'));
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_category_from_another_housing_is_not_found_and_is_not_listed(): void
    {
        [$admin, $housing] = $this->makeAdminHousing();
        [, $other] = $this->makeAdminHousing();
        $local = Category::factory()->create([
            'housing_id' => $housing->id,
            'name' => 'Meals',
        ]);
        $foreign = Category::factory()->create([
            'housing_id' => $other->id,
            'name' => 'Foreign sweets',
        ]);
        Sanctum::actingAs($admin);

        $show = $this->getJson('/api/v1/categories/'.$foreign->id);
        $this->assertErrorEnvelope($show, 404, 'NOT_FOUND');

        $list = $this->getJson('/api/v1/categories');
        $this->assertSuccessEnvelope($list);
        $this->assertPaginationMeta($list);
        $list->assertJsonPath('meta.total', 1);
        $list->assertJsonPath('data.0.id', $local->id);
        $list->assertJsonPath('data.0.housing_id', $housing->id);
        $this->assertSame([$housing->id], collect($list->json('data'))->pluck('housing_id')->unique()->values()->all());
        $this->assertStringNotContainsString('Foreign sweets', $list->getContent());
    }
}
