<?php

use App\Actions\Merchant\ResetMerchantPassword;
use App\Enums\UserAccountType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('resets a merchant password without requiring the old password', function () {
    $merchant = User::factory()->merchant()->create([
        'password' => 'old-password',
    ]);

    $updated = app(ResetMerchantPassword::class)->execute($merchant, 'new-secret-password');

    expect(Hash::check('new-secret-password', $updated->password))->toBeTrue()
        ->and(Hash::check('old-password', $updated->password))->toBeFalse();
});

it('hashes the new password', function () {
    $merchant = User::factory()->merchant()->create();

    app(ResetMerchantPassword::class)->execute($merchant, 'new-secret-password');

    expect($merchant->fresh()->password)->not->toBe('new-secret-password');
});

it('invalidates the remember token', function () {
    $merchant = User::factory()->merchant()->create([
        'remember_token' => 'existing-token',
    ]);

    app(ResetMerchantPassword::class)->execute($merchant, 'new-secret-password');

    expect($merchant->fresh()->remember_token)->not->toBe('existing-token')
        ->and($merchant->fresh()->remember_token)->not->toBeEmpty();
});

it('rejects users that are not merchants', function () {
    $user = User::factory()->create([
        'password' => 'original-password',
    ]);

    expect(fn () => app(ResetMerchantPassword::class)->execute($user, 'new-secret-password'))
        ->toThrow(fn (ValidationException $exception) => expect($exception->errors())
            ->toHaveKey('merchant'));

    expect($user->fresh()->account_type)->toBe(UserAccountType::ADMIN)
        ->and(Hash::check('original-password', $user->fresh()->password))->toBeTrue();
});
