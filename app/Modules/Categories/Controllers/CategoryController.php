<?php

namespace App\Modules\Categories\Controllers;

use App\Modules\Categories\Models\Category;
use App\Modules\Categories\Requests\StoreCategoryRequest;
use App\Modules\Categories\Requests\UpdateCategoryRequest;
use App\Modules\Categories\Requests\UpdateCategoryStatusRequest;
use App\Modules\Categories\Resources\CategoryResource;
use App\Modules\Categories\Services\CategoryService;
use App\Modules\Housing\Services\CurrentHousing;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends ApiController
{
    public function index(Request $request, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->paginated(
            CategoryResource::collection($categories->paginate($membership->housing_id, $request)),
            __('messages.categories_retrieved'),
        );
    }

    public function store(StoreCategoryRequest $request, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [Category::class, $membership->housing]);

        $category = $categories->create($membership->housing, $request->validated(), $membership);

        return $this->created(new CategoryResource($category), __('messages.category_created'));
    }

    public function show(Request $request, int $category, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $categories->findInHousing($membership->housing_id, $category);
        $this->authorize('view', $record);

        return $this->success(new CategoryResource($record), __('messages.category_retrieved'));
    }

    public function update(UpdateCategoryRequest $request, int $category, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $categories->findInHousing($membership->housing_id, $category);
        $this->authorize('update', $record);

        return $this->success(
            new CategoryResource($categories->update($record, $request->validated(), $membership)),
            __('messages.category_updated'),
        );
    }

    public function updateStatus(UpdateCategoryStatusRequest $request, int $category, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $categories->findInHousing($membership->housing_id, $category);
        $this->authorize('update', $record);

        return $this->success(new CategoryResource(
            $categories->setStatus($record, $request->boolean('is_active'), $membership)
        ), __('messages.category_status_updated'));
    }

    public function destroy(Request $request, int $category, CurrentHousing $currentHousing, CategoryService $categories): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $categories->findInHousing($membership->housing_id, $category);
        $this->authorize('delete', $record);
        $categories->delete($record);

        return $this->noContent(__('messages.category_deleted'));
    }
}
