<?php

namespace App\Modules\Members\Controllers;

use App\Modules\Housing\Services\CurrentHousing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Members\Requests\StoreMemberRequest;
use App\Modules\Members\Requests\UpdateMemberRequest;
use App\Modules\Members\Requests\UpdateMemberStatusRequest;
use App\Modules\Members\Resources\HousingMemberResource;
use App\Modules\Members\Services\MemberService;
use App\Shared\Enums\MemberStatus;
use App\Shared\Http\Controllers\ApiController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MemberController extends ApiController
{
    public function index(Request $request, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('view', $membership->housing);

        return $this->paginated(
            HousingMemberResource::collection($members->paginate($membership->housing_id, $request))
        );
    }

    public function store(StoreMemberRequest $request, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $this->authorize('create', [HousingMember::class, $membership->housing]);

        $member = $members->create($membership->housing, $request->validated());

        return $this->created(new HousingMemberResource($member));
    }

    public function show(Request $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('view', $record);

        return $this->success(new HousingMemberResource($record));
    }

    public function update(UpdateMemberRequest $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('update', $record);

        return $this->success(new HousingMemberResource($members->update($record, $request->validated())));
    }

    public function updateStatus(UpdateMemberStatusRequest $request, int $member, CurrentHousing $currentHousing, MemberService $members): JsonResponse
    {
        $membership = $currentHousing->membership($request->user());
        $record = $members->findInHousing($membership->housing_id, $member);
        $this->authorize('update', $record);

        return $this->success(new HousingMemberResource(
            $members->changeStatus($record, MemberStatus::from($request->string('status')->toString()))
        ));
    }
}
