<?php

use App\Actions\Merchant\UpdateMerchantStatus;
use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function createMerchantWithMerchantStatus(MerchantStatus $status): User
{
    $merchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($merchant)->create([
        'status' => $status,
    ]);

    return $merchant;
}

it('moves a pending merchant to active', function () {
    $merchant = createMerchantWithMerchantStatus(MerchantStatus::PENDING);

    app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::ACTIVE);

    expect($merchant->fresh()->merchantDetail->status)->toBe(MerchantStatus::ACTIVE);
});

it('moves an active merchant to suspended', function () {
    $merchant = createMerchantWithMerchantStatus(MerchantStatus::ACTIVE);

    app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::SUSPENDED);

    expect($merchant->fresh()->merchantDetail->status)->toBe(MerchantStatus::SUSPENDED);
});

it('reactivates a suspended merchant', function () {
    $merchant = createMerchantWithMerchantStatus(MerchantStatus::SUSPENDED);

    app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::ACTIVE);

    expect($merchant->fresh()->merchantDetail->status)->toBe(MerchantStatus::ACTIVE);
});

it('moves an active merchant to inactive', function () {
    $merchant = createMerchantWithMerchantStatus(MerchantStatus::ACTIVE);

    app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::INACTIVE);

    expect($merchant->fresh()->merchantDetail->status)->toBe(MerchantStatus::INACTIVE);
});

it('rejects users that are not merchants', function () {
    $user = User::factory()->create();
    $detail = MerchantDetail::factory()->forUser($user)->create([
        'status' => MerchantStatus::PENDING,
    ]);

    expect(fn () => app(UpdateMerchantStatus::class)->execute($user, MerchantStatus::ACTIVE))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())
            ->toHaveKey('merchant'));

    expect($detail->fresh()->status)->toBe(MerchantStatus::PENDING)
        ->and($user->fresh()->account_type)->toBe(UserAccountType::ADMIN);
});

it('rejects a merchant without a merchant detail', function () {
    $merchant = User::factory()->merchant()->create();

    expect(fn () => app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::ACTIVE))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())
            ->toHaveKey('merchant'));

    expect($merchant->fresh()->merchantDetail)->toBeNull();
});

it('returns the updated merchant with its detail loaded', function () {
    $merchant = createMerchantWithMerchantStatus(MerchantStatus::PENDING);

    $updated = app(UpdateMerchantStatus::class)->execute($merchant, MerchantStatus::ACTIVE);

    expect($updated->relationLoaded('merchantDetail'))->toBeTrue()
        ->and($updated->merchantDetail->status)->toBe(MerchantStatus::ACTIVE);
});
