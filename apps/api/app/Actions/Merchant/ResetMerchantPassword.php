<?php

namespace App\Actions\Merchant;

use App\Enums\UserAccountType;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetMerchantPassword
{
    public function execute(User $user, string $password): User
    {
        if ($user->account_type !== UserAccountType::MERCHANT) {
            throw ValidationException::withMessages([
                'merchant' => 'The specified user is not a merchant',
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        return $user->fresh();
    }
}
