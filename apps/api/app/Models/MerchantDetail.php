<?php

namespace App\Models;

use App\Enums\MerchantStatus;
use Database\Factories\MerchantDetailFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MerchantDetail extends Model
{
    /** @use HasFactory<MerchantDetailFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'business_name',
        'legal_name',
        'email',
        'phone',
        'website',
        'country_code',
        'currency_id',
        'status',
        'notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (MerchantDetail $merchant) {
            if (empty($merchant->public_id)) {
                $merchant->public_id = (string) Str::ulid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => MerchantStatus::class,
        ];
    }

    // ------------ RELATIONSHIP --------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function apiCredentials(): HasMany
    {
        return $this->hasMany(MerchantApiCredentials::class);
    }

    // ------------ END RELATIONSHIP ----------------------
}
