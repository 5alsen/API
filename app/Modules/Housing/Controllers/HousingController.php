<?php

namespace App\Modules\Housing\Controllers;

use App\Modules\Housing\Resources\HousingResource;
use App\Modules\Housing\Services\CurrentHousing;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HousingController extends ApiController
{
    public function show(Request $request, CurrentHousing $currentHousing): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->success(new HousingResource($membership->housing), __('messages.housing_retrieved'));
    }

    public function settings(Request $request, CurrentHousing $currentHousing): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->success([
            'housing_id' => $membership->housing_id,
            'currency' => config('finance.currency'),
            'money_scale' => config('finance.money_scale'),
            'quantity_scale' => config('finance.quantity_scale'),
            'rounding' => config('finance.rounding'),
            'equal_split' => config('finance.equal_split'),
            'debt_allocation' => config('finance.debt_allocation'),
        ], __('messages.housing_settings_retrieved'));
    }
}
