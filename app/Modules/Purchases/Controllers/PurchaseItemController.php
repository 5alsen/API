<?php

namespace App\Modules\Purchases\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Requests\StorePurchaseItemRequest;
use App\Modules\Purchases\Requests\UpdatePurchaseItemRequest;
use App\Modules\Purchases\Resources\PurchaseItemResource;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PurchaseItemController extends ApiController
{
    public function store(StorePurchaseItemRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->created(new PurchaseItemResource(
            $purchases->addItem($purchase, $request->validated())
        ));
    }

    public function update(UpdatePurchaseItemRequest $request, Purchase $purchase, PurchaseItem $item, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->success(new PurchaseItemResource(
            $purchases->updateItem($purchase, $item, $request->validated())
        ));
    }

    public function destroy(Request $request, Purchase $purchase, PurchaseItem $item, CurrentHousing $currentHousing, PurchaseService $purchases): Response
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);
        $purchases->deleteItem($purchase, $item);

        return response()->noContent();
    }
}
