<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'account_type'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'is_admin' => 'boolean',
            'password' => 'hashed',
            'account_type' => UserAccountType::class,
        ];
    }

    // ------------ RELATIONSHIP --------------------------

    public function merchantDetail(): HasOne
    {
        return $this->hasOne(MerchantDetail::class);
    }

    // ------------ END RELATIONSHIP ----------------------

    public function isAdmin(): bool
    {
        return $this->is_admin === true;
    }

    public function isMerchant(): bool
    {
        return $this->account_type === UserAccountType::MERCHANT;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isAdmin(),

            'merchant' => $this->isMerchant()
                && $this->merchantDetail?->status === MerchantStatus::ACTIVE,

            default => false,
        };
    }
}
