<?php

use App\Enums\ApiCredentialEnvironment;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use App\Services\MerchantApiCredentialService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function merchantApiIntegrityMerchant(): MerchantDetail
{
    return MerchantDetail::factory()->create();
}

it('prevents duplicate public keys at the database level', function () {
    $existing = MerchantApiCredentials::factory()->create();

    expect(fn () => MerchantApiCredentials::factory()->create([
        'public_key' => $existing->public_key,
    ]))->toThrow(UniqueConstraintViolationException::class);

    expect(MerchantApiCredentials::where('public_key', $existing->public_key)->count())->toBe(1);
});

it('allows multiple credentials to have a null replacement reference', function () {
    $merchant = merchantApiIntegrityMerchant();

    MerchantApiCredentials::factory()->forMerchant($merchant)->create(['replacement_for_id' => null]);
    MerchantApiCredentials::factory()->forMerchant($merchant)->create(['replacement_for_id' => null]);

    expect(MerchantApiCredentials::whereNull('replacement_for_id')->count())->toBe(2);
});

it('prevents one credential from having two replacements', function () {
    $old = MerchantApiCredentials::factory()->create();

    MerchantApiCredentials::factory()->replacementFor($old)->create();

    expect(fn () => MerchantApiCredentials::factory()->replacementFor($old)->create())
        ->toThrow(UniqueConstraintViolationException::class);

    expect(MerchantApiCredentials::where('replacement_for_id', $old->id)->count())->toBe(1);
});

it('prevents a credential from referencing a missing merchant', function () {
    expect(fn () => MerchantApiCredentials::factory()->create([
        'merchant_detail_id' => 999_999,
    ]))->toThrow(QueryException::class);

    expect(MerchantApiCredentials::count())->toBe(0);
});

it('prevents deleting a credential referenced by a replacement', function () {
    $old = MerchantApiCredentials::factory()->create();
    $replacement = MerchantApiCredentials::factory()->replacementFor($old)->create();

    expect(fn () => $old->delete())->toThrow(QueryException::class);

    expect(MerchantApiCredentials::find($old->id))->not->toBeNull()
        ->and(MerchantApiCredentials::find($replacement->id))->not->toBeNull();
});

it('rolls back the old credential expiration when replacement creation fails', function () {
    $this->travelTo(Carbon::parse('2026-01-01 12:00:00'));

    $merchant = merchantApiIntegrityMerchant();
    $old = app(MerchantApiCredentialService::class)
        ->create($merchant, ApiCredentialEnvironment::TEST)['credential'];

    Event::listen('eloquent.creating: '.MerchantApiCredentials::class, function () {
        throw new RuntimeException('Forced replacement creation failure');
    });

    expect(fn () => app(MerchantApiCredentialService::class)->rotate($merchant, $old->id))
        ->toThrow(RuntimeException::class, 'Forced replacement creation failure');

    expect(MerchantApiCredentials::count())->toBe(1)
        ->and($old->fresh()->expires_at)->toBeNull()
        ->and($old->fresh()->replacement)->toBeNull()
        ->and($old->fresh()->status->value)->toBe('active');
});
