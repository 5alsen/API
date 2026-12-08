<?php

namespace App\Modules\Purchases\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use App\Modules\Purchases\Requests\StorePurchaseItemParticipantRequest;
use App\Modules\Purchases\Requests\UpdatePurchaseItemParticipantRequest;
use App\Modules\Purchases\Resources\PurchaseItemParticipantResource;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PurchaseItemParticipantController extends ApiController
{
    public function index(Request $request, PurchaseItem $item, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $purchase = $this->scopedPurchase($item, $membership->housing_id);
        $this->authorize('view', $purchase);

        return $this->paginated(
            PurchaseItemParticipantResource::collection($purchases->paginateParticipants($item, $request)),
            __('messages.participants_retrieved'),
        );
    }

    public function store(StorePurchaseItemParticipantRequest $request, PurchaseItem $item, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $purchase = $this->scopedPurchase($item, $membership->housing_id);
        $this->authorize('update', $purchase);

        return $this->created(new PurchaseItemParticipantResource(
            $purchases->addParticipant($item, $request->validated(), $membership)
        ), __('messages.participant_created'));
    }

    public function update(UpdatePurchaseItemParticipantRequest $request, PurchaseItem $item, PurchaseItemParticipant $participant, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $purchase = $this->scopedPurchase($item, $membership->housing_id);
        $this->authorize('update', $purchase);

        return $this->success(new PurchaseItemParticipantResource(
            $purchases->updateParticipant($item, $participant, $request->validated(), $membership)
        ), __('messages.participant_updated'));
    }

    public function destroy(Request $request, PurchaseItem $item, PurchaseItemParticipant $participant, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $purchase = $this->scopedPurchase($item, $membership->housing_id);
        $this->authorize('update', $purchase);
        $purchases->deleteParticipant($item, $participant, $membership);

        return $this->noContent(__('messages.participant_deleted'));
    }

    private function scopedPurchase(PurchaseItem $item, int $housingId): Purchase
    {
        $purchase = $item->purchase()->firstOrFail();

        if ($purchase->housing_id !== $housingId) {
            throw DomainException::notFound(__('messages.not_found'));
        }

        return $purchase;
    }
}
