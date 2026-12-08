<?php

namespace App\Modules\Reports\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Reports\Requests\ReportRequest;
use App\Modules\Reports\Services\ReportsService;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;

class ReportController extends ApiController
{
    public function overview(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->overview($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Overview report retrieved.',
        );
    }

    public function expenses(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->expenses(
                $housing,
                $request->validated('from'),
                $request->validated('to'),
                $request->validated('group') ?? 'month',
                $request->validated('status') ?? 'confirmed',
            )->toArray(),
            'Expenses report retrieved.',
        );
    }

    public function categories(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->categories($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Categories report retrieved.',
        );
    }

    public function members(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->members($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Members report retrieved.',
        );
    }

    public function daily(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->daily($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Daily report retrieved.',
        );
    }

    public function weekly(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->weekly($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Weekly report retrieved.',
        );
    }

    public function monthly(
        ReportRequest $request,
        CurrentHousing $currentHousing,
        ReportsService $reports,
    ): JsonResponse {
        $housing = $this->housing($request, $currentHousing);

        return $this->success(
            $reports->monthly($housing, $request->validated('from'), $request->validated('to'))->toArray(),
            'Monthly report retrieved.',
        );
    }

    private function housing(ReportRequest $request, CurrentHousing $currentHousing): \App\Modules\Housing\Models\Housing
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $membership->housing;
    }
}
