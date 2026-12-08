<?php

namespace App\Modules\Purchases\Policies;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Modules\Purchases\Models\Purchase;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;

class PurchasePolicy
{
    public function viewAny(User $user, Housing $housing): bool
    {
        return $this->activeMember($user, $housing->id);
    }

    public function view(User $user, Purchase $purchase): bool
    {
        return $this->activeMember($user, $purchase->housing_id);
    }

    public function create(User $user, Housing $housing): bool
    {
        return $user->is_active && $this->activeMember($user, $housing->id);
    }

    public function update(User $user, Purchase $purchase): bool
    {
        // Draft status is rejected by the service as purchase_not_draft (422).
        return $this->activeMember($user, $purchase->housing_id);
    }

    public function delete(User $user, Purchase $purchase): bool
    {
        // Draft status is rejected by the service as purchase_not_draft (422).
        return $this->activeMember($user, $purchase->housing_id);
    }

    public function confirm(User $user, Purchase $purchase): bool
    {
        // Status stays a 422 from PurchaseValidationService. Denying it here would turn a second confirm into 403.
        return $this->isAdminOfHousing($user, $purchase->housing_id) && $user->is_active;
    }

    public function cancel(User $user, Purchase $purchase): bool
    {
        // Status stays a 422 from PurchaseValidationService. Denying it here would turn a second cancel into 403.
        return $this->isAdminOfHousing($user, $purchase->housing_id) && $user->is_active;
    }

    private function isAdminOfHousing(User $user, int $housingId): bool
    {
        return $user->housingMembers()
            ->where('housing_id', $housingId)
            ->where('role', HousingRole::Admin)
            ->where('status', MemberStatus::Active)
            ->exists();
    }

    private function activeMember(User $user, int $housingId): bool
    {
        return $user->housingMembers()
            ->where('housing_id', $housingId)
            ->where('status', MemberStatus::Active)
            ->exists();
    }
}
