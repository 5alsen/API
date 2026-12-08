<?php

namespace App\Modules\ActivityLogs\Controllers;

use App\Modules\ActivityLogs\Models\ActivityLog;
use App\Modules\ActivityLogs\Requests\IndexActivityLogsRequest;
use App\Modules\ActivityLogs\Resources\ActivityLogResource;
use App\Modules\Housing\Services\CurrentHousing;
use App\Shared\Http\Controllers\ApiController;
use App\Shared\Support\Pagination;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ActivityLogController extends ApiController
{
    public function index(
        IndexActivityLogsRequest $request,
        CurrentHousing $currentHousing,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('viewAny', [ActivityLog::class, $membership->housing]);

        $logs = ActivityLog::query()
            ->forHousing($membership->housing_id)
            ->with('member')
            ->when($request->filled('entity_type'), fn (Builder $query) => $query->where('entity_type', $request->string('entity_type')->toString()))
            ->when($request->filled('entity_id'), fn (Builder $query) => $query->where('entity_id', $request->integer('entity_id')))
            ->when($request->filled('action'), fn (Builder $query) => $query->where('action', $request->string('action')->toString()))
            ->when($request->filled('user_id'), fn (Builder $query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('from'), fn (Builder $query) => $query->where('created_at', '>=', $request->date('from')->startOfDay()))
            ->when($request->filled('to'), fn (Builder $query) => $query->where('created_at', '<=', $request->date('to')->endOfDay()))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(Pagination::perPage($request))
            ->withQueryString();

        return $this->paginated(
            ActivityLogResource::collection($logs),
            __('messages.activity_logs_retrieved'),
        );
    }

    public function show(ActivityLog $activityLog): JsonResponse
    {
        $this->authorize('view', $activityLog);

        return $this->success(
            new ActivityLogResource($activityLog->load('member')),
            __('messages.activity_log_retrieved'),
        );
    }
}
