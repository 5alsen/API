<?php

namespace App\Modules\Members\Models;

use App\Models\User;
use App\Modules\Housing\Models\Housing;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Database\Factories\HousingMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HousingMember extends Model
{
    /** @use HasFactory<HousingMemberFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'housing_id',
        'user_id',
        'display_name',
        'role',
        'status',
        'joined_at',
        'left_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => HousingRole::class,
            'status' => MemberStatus::class,
            'joined_at' => 'datetime',
            'left_at' => 'datetime',
        ];
    }

    protected static function newFactory(): HousingMemberFactory
    {
        return HousingMemberFactory::new();
    }

    public function housing(): BelongsTo
    {
        return $this->belongsTo(Housing::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === MemberStatus::Active;
    }
}
