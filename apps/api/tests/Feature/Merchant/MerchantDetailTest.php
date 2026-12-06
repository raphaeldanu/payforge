<?php

use App\Enums\MerchantStatus;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('generates a public id when one is not provided', function () {
    $detail = MerchantDetail::factory()->create(['public_id' => null]);

    expect($detail->public_id)->toBeString()->not->toBeEmpty();
});

it('keeps an explicitly provided public id', function () {
    $detail = MerchantDetail::factory()->create(['public_id' => '01J00000000000000000000000']);

    expect($detail->public_id)->toBe('01J00000000000000000000000');
});

it('rejects a duplicate public id', function () {
    $detail = MerchantDetail::factory()->create();

    expect(fn () => MerchantDetail::factory()->create([
        'public_id' => $detail->public_id,
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('casts the status to the merchant status enum', function () {
    $detail = MerchantDetail::factory()->create(['status' => MerchantStatus::SUSPENDED]);

    expect($detail->fresh()->status)->toBe(MerchantStatus::SUSPENDED);
});

it('belongs to a merchant account and a currency', function () {
    $merchant = User::factory()->merchant()->create();
    $currency = Currency::factory()->create(['code' => 'USD']);

    $detail = MerchantDetail::factory()->forUser($merchant)->create([
        'currency_id' => $currency->id,
    ]);

    expect($detail->user->is($merchant))->toBeTrue()
        ->and($detail->currency->is($currency))->toBeTrue();
});
