<?php

use App\Actions\Merchant\UpdateMerchant;
use App\Enums\MerchantStatus;
use App\Enums\UserAccountType;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/**
 * @return array{0: User, 1: MerchantDetail}
 */
function createMerchantForUpdate(string $password = 'secret-password'): array
{
    $merchant = User::factory()->merchant()->create([
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
        'password' => $password,
    ]);

    $detail = MerchantDetail::factory()->forUser($merchant)->create([
        'business_name' => 'Jamie Store',
        'legal_name' => 'Jamie Store LLC',
        'phone' => '+1-555-0101',
        'website' => 'https://jamie.example.test',
        'country_code' => 'US',
        'status' => MerchantStatus::PENDING,
        'notes' => 'Original notes.',
    ]);

    return [$merchant, $detail];
}

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function updateMerchantPayload(array $overrides = []): array
{
    return [
        'name' => 'Jamie Updated',
        'email' => 'jamie.updated@example.test',
        'business_name' => 'Updated Store',
        'legal_name' => 'Updated Store LLC',
        'phone' => '+1-555-0202',
        'website' => 'https://updated.example.test',
        'country_code' => 'CA',
        'notes' => 'Updated notes.',
        ...$overrides,
    ];
}

it('updates the merchant account and detail', function () {
    [$merchant, $detail] = createMerchantForUpdate();

    $updated = app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload());

    expect($updated->name)->toBe('Jamie Updated')
        ->and($updated->email)->toBe('jamie.updated@example.test')
        ->and($updated->merchantDetail->business_name)->toBe('Updated Store')
        ->and($updated->merchantDetail->legal_name)->toBe('Updated Store LLC')
        ->and($updated->merchantDetail->email)->toBe('jamie.updated@example.test')
        ->and($updated->merchantDetail->phone)->toBe('+1-555-0202')
        ->and($updated->merchantDetail->website)->toBe('https://updated.example.test')
        ->and($updated->merchantDetail->country_code)->toBe('CA')
        ->and($updated->merchantDetail->notes)->toBe('Updated notes.')
        ->and($updated->merchantDetail->status)->toBe(MerchantStatus::PENDING)
        ->and($merchant->fresh()->merchantDetail->business_name)->toBe('Updated Store');

    expect($detail->fresh()->business_name)->toBe('Updated Store');
});

it('hashes a new password when one is provided', function () {
    [$merchant] = createMerchantForUpdate();

    app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload([
        'password' => 'new-secret-password',
    ]));

    expect(Hash::check('new-secret-password', $merchant->fresh()->password))->toBeTrue()
        ->and(Hash::check('secret-password', $merchant->fresh()->password))->toBeFalse();
});

it('keeps the existing password when no password is provided', function () {
    [$merchant] = createMerchantForUpdate('original-password');

    app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload());
    app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload(['password' => '']));

    expect(Hash::check('original-password', $merchant->fresh()->password))->toBeTrue();
});

it('clears optional detail fields when they are omitted', function () {
    [$merchant] = createMerchantForUpdate();

    $updated = app(UpdateMerchant::class)->execute($merchant, [
        'name' => 'Jamie Updated',
        'email' => 'jamie.updated@example.test',
        'business_name' => 'Updated Store',
        'country_code' => 'CA',
    ]);

    expect($updated->merchantDetail->legal_name)->toBeNull()
        ->and($updated->merchantDetail->phone)->toBeNull()
        ->and($updated->merchantDetail->website)->toBeNull()
        ->and($updated->merchantDetail->notes)->toBeNull();
});

it('stores a distinct business email when one is provided', function () {
    [$merchant] = createMerchantForUpdate();

    app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload([
        'business_email' => 'billing@jamie.example.test',
    ]));

    expect($merchant->fresh()->email)->toBe('jamie.updated@example.test')
        ->and($merchant->fresh()->merchantDetail->email)->toBe('billing@jamie.example.test');
});

it('does not change the merchant currency', function () {
    [$merchant, $detail] = createMerchantForUpdate();
    $otherCurrency = Currency::factory()->create(['code' => 'EUR']);

    app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload([
        'currency_id' => $otherCurrency->id,
    ]));

    expect($detail->fresh()->currency_id)->toBe($detail->currency_id);
});

it('rejects users that are not merchants', function () {
    $user = User::factory()->create();
    $originalName = $user->name;

    expect(fn () => app(UpdateMerchant::class)->execute($user, updateMerchantPayload()))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())
            ->toHaveKey('merchant'));

    expect($user->fresh()->name)->toBe($originalName)
        ->and($user->fresh()->account_type)->toBe(UserAccountType::ADMIN);
});

it('rejects a merchant without a merchant detail and rolls back account changes', function () {
    $merchant = User::factory()->merchant()->create([
        'name' => 'Jamie Merchant',
        'email' => 'jamie@example.test',
    ]);

    expect(fn () => app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload()))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())
            ->toHaveKey('merchant'));

    expect($merchant->fresh()->name)->toBe('Jamie Merchant')
        ->and($merchant->fresh()->email)->toBe('jamie@example.test')
        ->and($merchant->fresh()->merchantDetail)->toBeNull();
});

it('returns the updated merchant with its detail loaded', function () {
    [$merchant] = createMerchantForUpdate();

    $updated = app(UpdateMerchant::class)->execute($merchant, updateMerchantPayload());

    expect($updated->relationLoaded('merchantDetail'))->toBeTrue();
});
