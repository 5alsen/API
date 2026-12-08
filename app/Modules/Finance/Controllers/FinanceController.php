<?php

namespace App\Modules\Finance\Controllers;

use App\Modules\Finance\Requests\BalanceRequest;
use App\Modules\Finance\Requests\DebtRequest;
use App\Modules\Finance\Requests\OverviewRequest;
use App\Modules\Finance\Resources\MemberBalanceDetailResource;
use App\Modules\Finance\Resources\MemberBalanceResource;
use App\Modules\Finance\Resources\OverviewResource;
use App\Modules\Finance\Resources\PairwiseDebtResource;
use App\Modules\Finance\Services\BalanceCalculationService;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\FinancialSummaryService;
use App\Modules\Finance\Services\MemberFinancialProfileService;
use App\Modules\Housing\Services\CurrentHousing;
use App\Shared\Http\Controllers\ApiController;
use App\Shared\Support\Money;
use App\Shared\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FinanceController extends ApiController
{
    public function overview(
        OverviewRequest $request,
        CurrentHousing $currentHousing,
        FinancialSummaryService $summary,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        $overview = $summary->overview(
            $membership->housing,
            $request->validated('from'),
            $request->validated('to'),
        );

        return $this->success(new OverviewResource($overview), __('messages.overview_retrieved'));
    }

    public function balances(
        BalanceRequest $request,
        CurrentHousing $currentHousing,
        BalanceCalculationService $balances,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->success(
            MemberBalanceResource::collection($balances->balancesForHousing($membership->housing)),
            __('messages.balances_retrieved'),
        );
    }

    public function memberBalances(
        BalanceRequest $request,
        CurrentHousing $currentHousing,
        MemberFinancialProfileService $profiles,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->success(
            MemberBalanceDetailResource::collection($profiles->memberBalances($membership->housing)),
            __('messages.member_balances_retrieved'),
        );
    }

    public function debts(
        DebtRequest $request,
        CurrentHousing $currentHousing,
        DebtCalculationService $debts,
    ): JsonResponse {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        $rows = $debts->outstandingDebtsForHousing($membership->housing);

        if ($request->filled('debtor_id')) {
            $debtorId = (int) $request->validated('debtor_id');
            $rows = $rows->filter(fn ($debt): bool => $debt->debtorId === $debtorId)->values();
        }

        if ($request->filled('creditor_id')) {
            $creditorId = (int) $request->validated('creditor_id');
            $rows = $rows->filter(fn ($debt): bool => $debt->creditorId === $creditorId)->values();
        }

        if ($request->filled('min_amount')) {
            $minimum = Money::of((string) $request->validated('min_amount'));
            $rows = $rows->filter(fn ($debt): bool => Money::compare($debt->amount, $minimum) >= 0)->values();
        }

        return $this->paginated(
            PairwiseDebtResource::collection($this->paginate($rows, $request)),
            __('messages.debts_retrieved'),
        );
    }

    /**
     * @param  Collection<int, mixed>  $rows
     */
    private function paginate(Collection $rows, DebtRequest $request): LengthAwarePaginator
    {
        $perPage = Pagination::perPage($request);
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );
    }
}
