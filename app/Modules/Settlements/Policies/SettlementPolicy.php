<?php

namespace App\Modules\Settlements\Policies;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use App\Modules\Settlements\Models\Settlement;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;

class SettlementPolicy
{
    public function viewAny(User $user, Housing $housing): bool
    {
        return $this->memberOf($user, $housing->id) !== null;
    }

    public function view(User $user, Settlement $settlement): bool
    {
        return $this->memberOf($user, $settlement->housing_id) !== null;
    }

    public function create(User $user, Housing $housing, int $fromMemberId): bool
    {
        $member = $this->memberOf($user, $housing->id);

        if ($member === null) {
            return false;
        }

        return $member->role === HousingRole::Admin || $member->id === $fromMemberId;
    }

    public function confirm(User $user, Settlement $settlement): bool
    {
        $member = $this->memberOf($user, $settlement->housing_id);

        return $member !== null && $member->role === HousingRole::Admin;
    }

    public function cancel(User $user, Settlement $settlement): bool
    {
        $member = $this->memberOf($user, $settlement->housing_id);

        if ($member === null) {
            return false;
        }

        if ($member->role === HousingRole::Admin) {
            return true;
        }

        return $settlement->status === SettlementStatus::Pending
            && $settlement->from_member_id === $member->id;
    }

    private function memberOf(User $user, int $housingId): ?HousingMember
    {
        if (! $user->is_active) {
            return null;
        }

        return $user->housingMembers()
            ->where('housing_id', $housingId)
            ->where('status', MemberStatus::Active)
            ->first();
    }
}
