<?php

namespace App\Actions\Merchant;

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpdateMerchantStatus
{
    public function execute(User $user, MerchantStatus $status): User
    {
        if ($user->account_type !== UserAccountType::MERCHANT) {
            throw ValidationException::withMessages([
                'merchant' => 'The specified user is not a merchant',
            ]);
        }

        return DB::transaction(function () use ($user, $status) {
            $user->loadMissing('merchantDetail');

            $merchantDetail = $user->merchantDetail;

            if (! $merchantDetail) {
                throw ValidationException::withMessages([
                    'merchant' => 'Merchant detail were not found',
                ]);
            }

            $merchantDetail->update(['status' => $status]);

            return $user->fresh()->load('merchantDetail');
        });
    }
}
