<?php

namespace App\Modules\ActivityLogs\Resources;

use App\Modules\ActivityLogs\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ActivityLog */
class ActivityLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'action' => [
                'value' => $this->action->value,
                'label' => $this->action->label(),
            ],
            'entity_type' => $this->entity_type,
            'entity_id' => $this->entity_id,
            'actor' => $this->member === null ? null : [
                'id' => $this->member->id,
                'display_name' => $this->member->display_name,
            ],
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'description' => $this->description,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
