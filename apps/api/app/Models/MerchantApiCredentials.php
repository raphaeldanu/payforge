<?php

namespace App\Models;

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use Database\Factories\MerchantApiCredentialsFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MerchantApiCredentials extends Model
{
    /** @use HasFactory<MerchantApiCredentialsFactory> */
    use HasFactory;

    protected $fillable = [
        'merchant_detail_id',
        'name',
        'replacement_for_id',
        'environment',
        'public_key',
        'secret_key',
        'status',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected $hidden = ['secret_key'];

    public function casts(): array
    {
        return [
            'environment' => ApiCredentialEnvironment::class,
            'secret_key' => 'encrypted',
            'status' => ApiCredentialStatus::class,
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function merchantDetail(): BelongsTo
    {
        return $this->belongsTo(MerchantDetail::class);
    }

    public function replacementFor(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replacement_for_id');
    }

    public function replacement(): HasOne
    {
        return $this->hasOne(self::class, 'replacement_for_id');
    }
}
