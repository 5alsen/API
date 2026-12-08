<?php

namespace App\Modules\Purchases\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Purchases\Models\Purchase;
use App\Modules\Purchases\Models\PurchasePayment;
use App\Modules\Purchases\Requests\StorePurchasePaymentRequest;
use App\Modules\Purchases\Requests\UpdatePurchasePaymentRequest;
use App\Modules\Purchases\Resources\PurchasePaymentResource;
use App\Modules\Purchases\Services\PurchaseService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PurchasePaymentController extends ApiController
{
    public function index(Request $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('view', $purchase);

        return $this->paginated(
            PurchasePaymentResource::collection($purchases->paginatePayments($purchase, $request))
        );
    }

    public function store(StorePurchasePaymentRequest $request, Purchase $purchase, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->created(new PurchasePaymentResource(
            $purchases->addPayment($purchase, $request->validated())
        ));
    }

    public function update(UpdatePurchasePaymentRequest $request, Purchase $purchase, PurchasePayment $payment, CurrentHousing $currentHousing, PurchaseService $purchases): JsonResponse
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);

        return $this->success(new PurchasePaymentResource(
            $purchases->updatePayment($purchase, $payment, $request->validated())
        ));
    }

    public function destroy(Request $request, Purchase $purchase, PurchasePayment $payment, CurrentHousing $currentHousing, PurchaseService $purchases): Response
    {
        $currentHousing->membership($request->user());
        $this->authorize('update', $purchase);
        $purchases->deletePayment($purchase, $payment);

        return response()->noContent();
    }
}
