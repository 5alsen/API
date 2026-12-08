<?php

namespace App\Modules\Settlements\Models;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Settlements\Enums\SettlementStatus;
use Database\Factories\Modules\Settlements\SettlementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Settlement extends Model
{
    /** @use HasFactory<SettlementFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'housing_id',
        'from_member_id',
        'to_member_id',
        'amount',
        'paid_at',
        'status',
        'notes',
        'created_by',
        'confirmed_by',
        'confirmed_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'status' => SettlementStatus::class,
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): SettlementFactory
    {
        return SettlementFactory::new();
    }

    public function housing(): BelongsTo
    {
        return $this->belongsTo(Housing::class);
    }

    public function fromMember(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'from_member_id');
    }

    public function toMember(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'to_member_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'created_by');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'confirmed_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'cancelled_by');
    }

    /**
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', SettlementStatus::Pending);
    }

    /**
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', SettlementStatus::Confirmed);
    }

    /**
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', SettlementStatus::Cancelled);
    }

    /**
     * @param  Builder<Settlement>  $query
     * @return Builder<Settlement>
     */
    public function scopeForHousing(Builder $query, int $housingId): Builder
    {
        return $query->where('housing_id', $housingId);
    }
}
