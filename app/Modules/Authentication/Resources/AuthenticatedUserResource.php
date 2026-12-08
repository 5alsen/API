<?php

namespace App\Modules\Authentication\Resources;

use App\Modules\Members\Resources\HousingMemberResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class AuthenticatedUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...(new UserResource($this->resource))->toArray($request),
            'memberships' => HousingMemberResource::collection($this->whenLoaded('housingMembers')),
        ];
    }
}
