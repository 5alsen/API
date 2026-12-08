<?php

namespace App\Modules\Members\Resources;

use App\Modules\Authentication\Resources\UserResource;
use App\Modules\Housing\Resources\HousingResource;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Modules\Members\Models\HousingMember */
class HousingMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'housing_id' => $this->housing_id,
            'user_id' => $this->user_id,
            'display_name' => $this->display_name,
            'role' => $this->role instanceof HousingRole ? $this->role->value : $this->role,
            'status' => $this->status instanceof MemberStatus ? $this->status->value : $this->status,
            'joined_at' => $this->joined_at,
            'left_at' => $this->left_at,
            'user' => new UserResource($this->whenLoaded('user')),
            'housing' => new HousingResource($this->whenLoaded('housing')),
        ];
    }
}
