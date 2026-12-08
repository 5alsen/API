<?php

namespace Database\Factories\Modules\Purchases;

use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Models\PurchaseItem;
use App\Modules\Purchases\Models\PurchaseItemParticipant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseItemParticipant>
 */
class PurchaseItemParticipantFactory extends Factory
{
    protected $model = PurchaseItemParticipant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_item_id' => PurchaseItem::factory(),
            'member_id' => HousingMember::factory(),
            'share_amount' => '10.00',
        ];
    }
}
