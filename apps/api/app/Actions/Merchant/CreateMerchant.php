<?php

namespace App\Actions\Merchant;

use App\Enums\CurrencyStatus;
use App\Enums\UserAccountType;
use App\Models\Currency;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CreateMerchant
{
    public function execute(array $data): User
    {
        $currency = Currency::query()
            ->whereKey($data['currency_id'])
            ->where('status', CurrencyStatus::ACTIVE)
            ->first();

        if (! $currency) {
            throw ValidationException::withMessages([
                'currency_id' => 'The selected currency is unavailable',
            ]);
        }

        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'is_admin' => false,
                'account_type' => UserAccountType::MERCHANT,
            ]);

            $user->merchantDetail()->create([
                'public_id' => Str::ulid(),
                'business_name' => $data['business_name'],
                'legal_name' => $data['legal_name'] ?? null,
                'email' => $data['business_email'] ?? $data['email'],
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'country_code' => $data['country_code'],
                'currency_id' => $data['currency_id'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
            ]);

            return $user->load('merchantDetail.currency');
        });
    }
}
