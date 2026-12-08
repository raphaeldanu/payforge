<?php

use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\User;

it('labels every merchant status', function () {
    expect(MerchantStatus::PENDING->label())->toBe('Pending')
        ->and(MerchantStatus::ACTIVE->label())->toBe('Active')
        ->and(MerchantStatus::SUSPENDED->label())->toBe('Suspended')
        ->and(MerchantStatus::INACTIVE->label())->toBe('Inactive');
});

it('identifies merchant accounts', function () {
    expect(User::factory()->merchant()->make()->isMerchant())->toBeTrue()
        ->and(User::factory()->make(['account_type' => UserAccountType::ADMIN])->isMerchant())->toBeFalse();
});
