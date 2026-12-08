<?php

namespace App\Modules\Housing\Services;

use App\Models\User;
use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;
use App\Shared\Http\ErrorCode;
use Illuminate\Http\Request;

class CurrentHousing
{
    public function __construct(private readonly Request $request) {}

    public function membership(User $user): HousingMember
    {
        $query = $user->housingMembers()->with('housing');
        $requestedId = $this->request->header('X-Housing-Id');

        if ($requestedId !== null && $requestedId !== '') {
            $membership = (clone $query)->where('housing_id', $requestedId)->first();

            if (! $membership) {
                throw DomainException::notFound('Not found.');
            }

            $this->assertActive($membership);

            return $membership;
        }

        $memberships = $query->get();

        if ($memberships->isEmpty()) {
            throw new DomainException('You are not a member of any housing.', ErrorCode::Forbidden, 403, 'housing_required');
        }

        if ($memberships->count() > 1) {
            throw DomainException::conflict('Multiple housings available. Specify X-Housing-Id.', 'housing_required');
        }

        $membership = $memberships->first();
        $this->assertActive($membership);

        return $membership;
    }

    private function assertActive(HousingMember $membership): void
    {
        if ($membership->status !== MemberStatus::Active) {
            throw new DomainException(
                'Your membership in this housing is not active.',
                ErrorCode::Forbidden,
                403,
                'housing_forbidden',
            );
        }
    }
}
