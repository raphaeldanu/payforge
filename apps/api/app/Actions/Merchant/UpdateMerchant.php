<?php

namespace App\Actions\Merchant;

use App\Enums\UserAccountType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UpdateMerchant
{
    public function execute(User $user, array $data): User
    {
        if ($user->account_type != UserAccountType::MERCHANT) {
            throw ValidationException::withMessages([
                'merchant' => 'The specified user is not a merchant',
            ]);
        }

        return DB::transaction(function () use ($user, $data) {
            $updateUserData = [
                'name' => $data['name'],
                'email' => $data['email'],
            ];

            if (! empty($data['password'])) {
                $updateUserData['password'] = Hash::make($data['password']);
            }

            $user->update($updateUserData);

            $user->loadMissing('merchantDetail');

            $merchantDetail = $user->merchantDetail;

            if (! $merchantDetail) {
                throw ValidationException::withMessages([
                    'merchant' => 'Merchant detail were not found',
                ]);
            }

            $merchantDetailData = [
                'business_name' => $data['business_name'],
                'legal_name' => $data['legal_name'] ?? null,
                'email' => $data['business_email'] ?? $data['email'],
                'phone' => $data['phone'] ?? null,
                'website' => $data['website'] ?? null,
                'country_code' => $data['country_code'],
                'notes' => $data['notes'] ?? null,
            ];

            $merchantDetail->update($merchantDetailData);

            return $user->fresh()->load('merchantDetail');
        });
    }
}
