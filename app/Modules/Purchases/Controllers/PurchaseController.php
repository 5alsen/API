<?php

namespace App\Modules\Purchases\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Requests\CancelPurchaseRequest;
use App\Modules\Purchases\Requests\IndexPurchasesRequest;
use App\Modules\Purchases\Requests\StorePurchaseRequest;
use App\Modules\Purchases\Requests\UpdatePurchaseRequest;
use App\Modules\Purchases\Resources\PurchaseResource;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseController extends ApiController
{
    public function index(IndexPurchasesRequest $request, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('viewAny', [Purchase::class, $membership->housing]);

        return $this->paginated(
            PurchaseResource::collection($purchases->paginate($membership->housing_id, $request)),
            __('messages.purchases_retrieved'),
        );
    }

    public function store(StorePurchaseRequest $request, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [Purchase::class, $membership->housing]);

        return $this->created(
            new PurchaseResource($purchases->createDraft($membership, $request->validated())),
            __('messages.purchase_created'),
        );
    }

    public function show(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('view', $purchase);

        return $this->success(new PurchaseResource($purchase->load(
            $purchases->detailRelations($purchases->wantsInclude($request, 'allocations'))
        )), __('messages.purchase_retrieved'));
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->success(
            new PurchaseResource($purchases->updateDraft($purchase, $request->validated(), $membership)),
            __('messages.purchase_updated'),
        );
    }

    public function destroy(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('delete', $purchase);
        $purchases->deleteDraft($purchase);

        return $this->noContent(__('messages.purchase_deleted'));
    }

    public function confirm(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('confirm', $purchase);

        return $this->success(
            new PurchaseResource($purchases->confirm($purchase, $membership)),
            __('messages.purchase_confirmed'),
        );
    }

    public function cancel(CancelPurchaseRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('cancel', $purchase);

        return $this->success(
            new PurchaseResource($purchases->cancel($purchase, $membership, $request->validated('cancellation_reason'))),
            __('messages.purchase_cancelled'),
        );
    }
}
