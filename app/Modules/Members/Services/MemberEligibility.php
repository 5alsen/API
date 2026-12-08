<?php

namespace App\Modules\Members\Services;

use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\MemberStatus;
use App\Shared\Exceptions\DomainException;

class MemberEligibility
{
    public function assertCanParticipate(HousingMember $member, int $housingId): void
    {
        if ($member->housing_id !== $housingId) {
            throw DomainException::businessRule(
                'The member does not belong to this housing.',
                'invalid_member',
            );
        }

        if ($member->status !== MemberStatus::Active) {
            throw DomainException::businessRule(
                'Inactive or departed members cannot participate in new purchases.',
                'inactive_member',
            );
        }
    }
}
