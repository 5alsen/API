<?php

namespace App\Modules\Categories\Services;

use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\ActivityLogs\Services\ActivityLogger;
use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CategoryService
{
    public function __construct(
        private readonly ActivityLogger $logger,
    ) {}

    public function paginate(int $housingId, Request $request): LengthAwarePaginator
    {
        return Category::query()
            ->where('housing_id', $housingId)
            ->when($request->filled('is_active'), fn ($query) => $query->where('is_active', $request->boolean('is_active')))
            ->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search')->toString().'%'))
            ->orderBy('name')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();
    }

    public function findInHousing(int $housingId, int $categoryId): Category
    {
        return Category::query()
            ->where('housing_id', $housingId)
            ->findOrFail($categoryId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Housing $housing, array $data, HousingMember $actor): Category
    {
        $name = trim($data['name']);
        $this->assertUniqueName($housing->id, $name);

        try {
            $category = Category::query()->create([
                'housing_id' => $housing->id,
                'name' => $name,
                'description' => $data['description'] ?? null,
                'icon' => $data['icon'] ?? null,
                'color' => $data['color'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => __('validation.attributes.name')]),
            ]);
        }

        $this->logger->log(
            $actor,
            ActivityAction::CategoryCreated,
            'Category',
            $category->id,
            newValues: $this->categoryFields($category),
            description: __('messages.activity_category_created', ['name' => $category->name]),
        );

        return $category;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data, HousingMember $actor): Category
    {
        $old = $this->categoryFields($category);
        if (array_key_exists('name', $data)) {
            $name = trim($data['name']);
            $this->assertUniqueName($category->housing_id, $name, $category->id);
            $category->name = $name;
        }

        foreach (['description', 'icon', 'color'] as $field) {
            if (array_key_exists($field, $data)) {
                $category->{$field} = $data[$field];
            }
        }

        if (array_key_exists('is_active', $data)) {
            $category->is_active = (bool) $data['is_active'];
        }

        try {
            $category->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => __('validation.attributes.name')]),
            ]);
        }

        $category = $category->refresh();

        $this->logger->log(
            $actor,
            ActivityAction::CategoryUpdated,
            'Category',
            $category->id,
            oldValues: $old,
            newValues: $this->categoryFields($category),
            description: __('messages.activity_category_updated', ['name' => $category->name]),
        );

        return $category;
    }

    public function setStatus(Category $category, bool $isActive, HousingMember $actor): Category
    {
        $old = $category->is_active;
        $category->is_active = $isActive;
        $category->save();
        $category = $category->refresh();

        $this->logger->log(
            $actor,
            ActivityAction::CategoryStatusChanged,
            'Category',
            $category->id,
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => $category->is_active],
            description: __('messages.activity_category_status_changed', ['name' => $category->name]),
        );

        return $category;
    }

    /**
     * @return array<string, mixed>
     */
    private function categoryFields(Category $category): array
    {
        return [
            'name' => $category->name,
            'description' => $category->description,
            'icon' => $category->icon,
            'color' => $category->color,
            'is_active' => $category->is_active,
        ];
    }

    public function delete(Category $category): void
    {
        if (Schema::hasTable('purchase_items') && DB::table('purchase_items')->where('category_id', $category->id)->exists()) {
            throw DomainException::conflict(
                __('messages.category_in_use'),
                'category_in_use',
            );
        }

        $category->delete();
    }

    private function assertUniqueName(int $housingId, string $name, ?int $ignoreId = null): void
    {
        $exists = Category::query()
            ->where('housing_id', $housingId)
            ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => __('validation.attributes.name')]),
            ]);
        }
    }
}
