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
use Illuminate\Http\Response;

class PurchaseController extends ApiController
{
    public function index(IndexPurchasesRequest $request, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('viewAny', [Purchase::class, $membership->housing]);

        return $this->paginated(
            PurchaseResource::collection($purchases->paginate($membership->housing_id, $request))
        );
    }

    public function store(StorePurchaseRequest $request, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [Purchase::class, $membership->housing]);

        return $this->created(new PurchaseResource($purchases->createDraft($membership, $request->validated())));
    }

    public function show(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('view', $purchase);

        return $this->success(new PurchaseResource($purchase->load(
            $purchases->detailRelations($purchases->wantsInclude($request, 'allocations'))
        )));
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->success(new PurchaseResource($purchases->updateDraft($purchase, $request->validated())));
    }

    public function destroy(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): Response
    {
        $currentHousing->membership($request->user());
        $this->authorize('delete', $purchase);
        $purchases->deleteDraft($purchase);

        return response()->noContent();
    }

    public function confirm(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('confirm', $purchase);

        return $this->success(
            new PurchaseResource($purchases->confirm($purchase, $membership)),
            'Purchase confirmed.',
        );
    }

    public function cancel(CancelPurchaseRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('cancel', $purchase);

        return $this->success(
            new PurchaseResource($purchases->cancel($purchase, $membership, $request->validated('cancellation_reason'))),
            'Purchase cancelled.',
        );
    }
}
