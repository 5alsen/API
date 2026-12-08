<?php

namespace App\Modules\Reports\Controllers;

use App\Modules\Housing\Models\Housing;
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
            __('messages.overview_report_retrieved'),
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
            __('messages.expenses_report_retrieved'),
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
            __('messages.categories_report_retrieved'),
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
            __('messages.members_report_retrieved'),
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
            __('messages.daily_report_retrieved'),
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
            __('messages.weekly_report_retrieved'),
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
            __('messages.monthly_report_retrieved'),
        );
    }

    private function housing(ReportRequest $request, CurrentHousing $currentHousing): Housing
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $membership->housing;
    }
}
