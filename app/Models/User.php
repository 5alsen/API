<?php

namespace App\Models;

use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;
use App\Shared\Enums\MemberStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'password',
        'is_active',
        'last_login_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function username(): string
    {
        return 'username';
    }

    public function housingMembers(): HasMany
    {
        return $this->hasMany(HousingMember::class);
    }

    public function isActiveAdminOf(int $housingId): bool
    {
        return $this->housingMembers()
            ->where('housing_id', $housingId)
            ->where('role', HousingRole::Admin)
            ->where('status', MemberStatus::Active)
            ->whereHas('user', fn ($query) => $query->where('is_active', true))
            ->exists();
    }

    public function belongsToHousing(int $housingId): bool
    {
        return $this->housingMembers()
            ->where('housing_id', $housingId)
            ->exists();
    }
}
