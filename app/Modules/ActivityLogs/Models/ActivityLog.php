<?php

namespace App\Modules\ActivityLogs\Models;

use App\Models\User;
use App\Modules\ActivityLogs\Enums\ActivityAction;
use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'housing_id',
        'user_id',
        'member_id',
        'action',
        'entity_type',
        'entity_id',
        'old_values',
        'new_values',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('Activity logs are append-only and cannot be updated.');
        });
    }

    public function delete()
    {
        throw new LogicException('Activity logs are append-only and cannot be deleted.');
    }

    public function forceDelete()
    {
        throw new LogicException('Activity logs are append-only and cannot be deleted.');
    }

    public function housing(): BelongsTo
    {
        return $this->belongsTo(Housing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'member_id');
    }

    /**
     * @param  Builder<ActivityLog>  $query
     * @return Builder<ActivityLog>
     */
    public function scopeForHousing(Builder $query, int $housingId): Builder
    {
        return $query->where('housing_id', $housingId);
    }
}
