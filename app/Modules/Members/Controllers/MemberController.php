<?php

namespace App\Modules\Members\Controllers;

use App\Modules\Finance\Requests\TransactionRequest;
use App\Modules\Finance\Resources\MemberFinancialProfileResource;
use App\Modules\Finance\Resources\MemberTransactionResource;
use App\Modules\Finance\Resources\PairwiseDebtResource;
use App\Modules\Finance\Services\DebtCalculationService;
use App\Modules\Finance\Services\MemberFinancialProfileService;
use App\Modules\Finance\Services\MemberTransactionService;
use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Members\Requests\StoreMemberRequest;
use App\Modules\Members\Requests\UpdateMemberRequest;
use App\Modules\Members\Requests\UpdateMemberStatusRequest;
use App\Modules\Members\Resources\HousingMemberResource;
use App\Modules\Members\Services\MemberService;
use App\Shared\Enums\MemberStatus;
use App\Shared\Http\Controllers\ApiController;
use App\Shared\Support\Pagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class MemberController extends ApiController
{
    public function index(Request $request, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->paginated(
            HousingMemberResource::collection($members->paginate($membership->housing_id, $request)),
            __('messages.members_retrieved'),
        );
    }

    public function store(StoreMemberRequest $request, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [HousingMember::class, $membership->housing]);

        $member = $members->create($membership->housing, $request->validated(), $membership);

        return $this->created(new HousingMemberResource($member), __('messages.member_created'));
    }

    public function show(Request $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('view', $record);

        return $this->success(new HousingMemberResource($record), __('messages.member_retrieved'));
    }

    public function update(UpdateMemberRequest $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('update', $record);

        return $this->success(
            new HousingMemberResource($members->update($record, $request->validated(), $membership)),
            __('messages.member_updated'),
        );
    }

    public function updateStatus(UpdateMemberStatusRequest $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('update', $record);

        return $this->success(new HousingMemberResource(
            $members->changeStatus($record, MemberStatus::from($request->string('status')->toString()), $membership)
        ), __('messages.member_status_updated'));
    }

    public function financialProfile(
        Request $request,
        int $member,
        CurrentHousing $currentHousing,
        MemberFinancialProfileService $profiles,
    ): JsonResponse {
        $record = $this->memberInHousing($request, $member, $currentHousing);
        $this->authorize('view', $record);

        return $this->success(new MemberFinancialProfileResource($profiles->profile($record)), __('messages.financial_profile_retrieved'));
    }

    public function transactions(
        TransactionRequest $request,
        int $member,
        CurrentHousing $currentHousing,
        MemberTransactionService $transactions,
    ): JsonResponse {
        $record = $this->memberInHousing($request, $member, $currentHousing);
        $this->authorize('view', $record);

        $rows = $transactions->forMember(
            $record,
            $request->validated('type'),
            $request->validated('from'),
            $request->validated('to'),
        );

        $perPage = Pagination::perPage($request);
        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return $this->paginated(MemberTransactionResource::collection($paginator), __('messages.transactions_retrieved'));
    }

    public function debts(
        Request $request,
        int $member,
        CurrentHousing $currentHousing,
        DebtCalculationService $debts,
    ): JsonResponse {
        $record = $this->memberInHousing($request, $member, $currentHousing);
        $this->authorize('view', $record);
        $outstanding = $debts->outstandingDebtsForMember($record);

        return $this->success([
            'receivables_from' => PairwiseDebtResource::collection($outstanding['receivables_from']),
            'payables_to' => PairwiseDebtResource::collection($outstanding['payables_to']),
        ], __('messages.member_debts_retrieved'));
    }

    private function memberInHousing(Request $request, int $member, CurrentHousing $currentHousing): HousingMember
    {
        $membership = $currentHousing->membership($request->user());

        return HousingMember::query()
            ->where('housing_id', $membership->housing_id)
            ->findOrFail($member);
    }
}
