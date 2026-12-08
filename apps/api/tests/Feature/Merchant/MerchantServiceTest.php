<?php

use App\Models\MerchantDetail;
use App\Models\User;
use App\Services\MerchantService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function merchantServiceMerchant(): User
{
    $merchant = User::factory()->merchant()->create();

    MerchantDetail::factory()->forUser($merchant)->create();

    return $merchant;
}

it('queries only merchant accounts', function () {
    $merchant = merchantServiceMerchant();
    $otherMerchant = merchantServiceMerchant();
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create();

    $results = app(MerchantService::class)->query()->get();

    expect($results->pluck('id')->all())
        ->toContain($merchant->id, $otherMerchant->id)
        ->not->toContain($admin->id, $user->id)
        ->toHaveCount(2);
});

it('eager loads the merchant detail and currency', function () {
    $merchant = merchantServiceMerchant();

    $result = app(MerchantService::class)->query()->whereKey($merchant->id)->firstOrFail();

    expect($result->relationLoaded('merchantDetail'))->toBeTrue()
        ->and($result->merchantDetail->relationLoaded('currency'))->toBeTrue();
});

it('finds a merchant by id', function () {
    $merchant = merchantServiceMerchant();

    $result = app(MerchantService::class)->findById($merchant->id);

    expect($result)->not->toBeNull()
        ->and($result->is($merchant))->toBeTrue();
});

it('returns null when finding a missing or non-merchant id', function () {
    $admin = User::factory()->admin()->create();

    $service = app(MerchantService::class);

    expect($service->findById($admin->id))->toBeNull()
        ->and($service->findById(999_999))->toBeNull();
});

it('finds a merchant by public id', function () {
    $merchant = merchantServiceMerchant();
    $publicId = $merchant->merchantDetail->public_id;

    $result = app(MerchantService::class)->findByPublicId($publicId);

    expect($result)->not->toBeNull()
        ->and($result->is($merchant))->toBeTrue();
});

it('returns null when finding an unknown public id', function () {
    merchantServiceMerchant();

    expect(app(MerchantService::class)->findByPublicId('01J00000000000000000000000'))->toBeNull();
});
