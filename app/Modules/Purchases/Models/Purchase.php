<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Housing\Models\Housing;
use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Enums\PurchaseStatus;
use Database\Factories\Modules\Purchases\PurchaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'housing_id',
        'title',
        'total_amount',
        'purchased_at',
        'notes',
        'status',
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
            'total_amount' => 'decimal:2',
            'purchased_at' => 'datetime',
            'status' => PurchaseStatus::class,
            'confirmed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PurchaseFactory
    {
        return PurchaseFactory::new();
    }

    public function housing(): BelongsTo
    {
        return $this->belongsTo(Housing::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'created_by');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'confirmed_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PurchasePayment::class);
    }

    public function debtAllocations(): HasMany
    {
        return $this->hasMany(PurchaseDebtAllocation::class);
    }

    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PurchaseStatus::Draft);
    }

    public function scopeConfirmed(Builder $query): Builder
    {
        return $query->where('status', PurchaseStatus::Confirmed);
    }

    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', PurchaseStatus::Cancelled);
    }

    public function scopeForHousing(Builder $query, int $housingId): Builder
    {
        return $query->where('housing_id', $housingId);
    }
}
