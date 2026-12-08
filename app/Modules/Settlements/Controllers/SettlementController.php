<?php

namespace App\Modules\Settlements\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Settlements\Models\Settlement;
use App\Modules\Settlements\Requests\CancelSettlementRequest;
use App\Modules\Settlements\Requests\IndexSettlementsRequest;
use App\Modules\Settlements\Requests\StoreSettlementRequest;
use App\Modules\Settlements\Resources\SettlementResource;
use App\Modules\Settlements\Services\SettlementService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class SettlementController extends ApiController
{
    public function index(
        IndexSettlementsRequest $request,
        CurrentHousing $currentHousing,
        SettlementService $settlements,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('viewAny', [Settlement::class, $membership->housing]);

        return $this->paginated(
            SettlementResource::collection($settlements->paginate($membership->housing_id, $request)),
            'Settlements retrieved.',
        );
    }

    public function store(
        StoreSettlementRequest $request,
        CurrentHousing $currentHousing,
        SettlementService $settlements,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [Settlement::class, $membership->housing, (int) $request->validated('from_member_id')]);

        return $this->created(
            new SettlementResource($settlements->create($membership, $request->validated())),
            'Settlement created.',
        );
    }

    public function show(Settlement $settlement): JsonResponse
    {
        $this->authorize('view', $settlement);
        $settlement->load(['fromMember', 'toMember', 'createdBy', 'confirmedBy', 'cancelledBy']);

        return $this->success(new SettlementResource($settlement), 'Settlement retrieved.');
    }

    public function confirm(
        Settlement $settlement,
        CurrentHousing $currentHousing,
        SettlementService $settlements,
    ): JsonResponse {
        $membership = $currentHousing->membership(request()->user());
        $this->authorize('confirm', $settlement);

        return $this->success(
            new SettlementResource($settlements->confirm($settlement, $membership)),
            'Settlement confirmed.',
        );
    }

    public function cancel(
        CancelSettlementRequest $request,
        Settlement $settlement,
        CurrentHousing $currentHousing,
        SettlementService $settlements,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('cancel', $settlement);

        return $this->success(
            new SettlementResource($settlements->cancel(
                $settlement,
                $membership,
                $request->string('cancellation_reason')->toString(),
            )),
            'Settlement cancelled.',
        );
    }
}
