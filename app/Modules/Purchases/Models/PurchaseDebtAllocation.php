<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Members\Models\HousingMember;
use Database\Factories\Modules\Purchases\PurchaseDebtAllocationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseDebtAllocation extends Model
{
    /** @use HasFactory<PurchaseDebtAllocationFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'housing_id',
        'purchase_id',
        'debtor_member_id',
        'creditor_member_id',
        'amount',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PurchaseDebtAllocationFactory
    {
        return PurchaseDebtAllocationFactory::new();
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function debtor(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'debtor_member_id');
    }

    public function creditor(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'creditor_member_id');
    }
}
