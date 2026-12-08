<?php

namespace App\Modules\Purchases\Models;

use App\Modules\Members\Models\HousingMember;
use Database\Factories\Modules\Purchases\PurchaseItemParticipantFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItemParticipant extends Model
{
    /** @use HasFactory<PurchaseItemParticipantFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'purchase_item_id',
        'member_id',
        'share_amount',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'share_amount' => 'decimal:2',
        ];
    }

    protected static function newFactory(): PurchaseItemParticipantFactory
    {
        return PurchaseItemParticipantFactory::new();
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PurchaseItem::class, 'purchase_item_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(HousingMember::class, 'member_id');
    }
}
