<?php

namespace App\Modules\Categories\Services;

use App\Modules\Categories\Models\Category;
use App\Modules\Housing\Models\Housing;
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
    public function create(Housing $housing, array $data): Category
    {
        $name = trim($data['name']);
        $this->assertUniqueName($housing->id, $name);

        try {
            return Category::query()->create([
                'housing_id' => $housing->id,
                'name' => $name,
                'description' => $data['description'] ?? null,
                'icon' => $data['icon'] ?? null,
                'color' => $data['color'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => 'A category with this name already exists in this housing.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Category $category, array $data): Category
    {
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
                'name' => 'A category with this name already exists in this housing.',
            ]);
        }

        return $category->refresh();
    }

    public function setStatus(Category $category, bool $isActive): Category
    {
        $category->is_active = $isActive;
        $category->save();

        return $category->refresh();
    }

    public function delete(Category $category): void
    {
        if (Schema::hasTable('purchase_items') && DB::table('purchase_items')->where('category_id', $category->id)->exists()) {
            throw DomainException::conflict(
                'This category is used by purchase items and cannot be deleted. Deactivate it instead.',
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
                'name' => 'A category with this name already exists in this housing.',
            ]);
        }
    }
}
