<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Members\Models\HousingMember;
use Database\Factories\Modules\Purchases\PurchasePaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchasePayment extends Model
{
    /** @use HasFactory<PurchasePaymentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'purchase_id',
        'member_id',
        'amount',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    protected static function newFactory(): PurchasePaymentFactory
    {
        return PurchasePaymentFactory::new();
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'member_id');
    }
}
