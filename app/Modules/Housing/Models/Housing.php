<?php

namespace App\Modules\Housing\Models;

use App\Models\User;
use App\Modules\Categories\Models\Category;
use App\Modules\Members\Models\HousingMember;
use Database\Factories\HousingFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Housing extends Model
{
    /** @use HasFactory<HousingFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'created_by',
    ];

    protected static function newFactory(): HousingFactory
    {
        return HousingFactory::new();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(HousingMember::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }
}
