<?php

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use App\Services\MerchantApiCredentialService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

const EXPECTED_AUTH_EXCEPTION_MESSAGE = 'Invalid API credentials.';

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-01-01 12:00:00'));
    Log::spy();
});

function merchantApiLookupService(): MerchantApiCredentialService
{
    return app(MerchantApiCredentialService::class);
}

function merchantApiLookupMerchant(): MerchantDetail
{
    return MerchantDetail::factory()->create();
}

function merchantApiLookupCredential(array $attributes = []): MerchantApiCredentials
{
    return MerchantApiCredentials::factory()->create($attributes);
}

function captureLookupException(Closure $callback): ?AuthenticationException
{
    try {
        $callback();
    } catch (AuthenticationException $exception) {
        return $exception;
    }

    return null;
}

function assertSafeAuthenticationLogContext(array $context, ?string $secretKey = null): void
{
    expect($context)
        ->not->toHaveKey('secret_key')
        ->not->toHaveKey('secretKey')
        ->not->toHaveKey('request')
        ->not->toHaveKey('headers')
        ->not->toHaveKey('authorization')
        ->not->toHaveKey('payload')
        ->not->toHaveKey('body');

    if ($secretKey !== null) {
        expect(json_encode($context))->not->toContain($secretKey);
    }
}

it('returns the correct credential for a valid public key', function () {
    $credential = merchantApiLookupCredential();

    $result = merchantApiLookupService()->findValidCredential($credential->public_key);

    expect($result->is($credential))->toBeTrue()
        ->and($result->id)->toBe($credential->id)
        ->and($result->public_key)->toBe($credential->public_key);
});

it('returns the correct merchant relationship', function () {
    $merchant = merchantApiLookupMerchant();
    $credential = MerchantApiCredentials::factory()->forMerchant($merchant)->create();

    $result = merchantApiLookupService()->findValidCredential($credential->public_key);

    expect($result->merchantDetail->is($merchant))->toBeTrue()
        ->and($result->merchant_detail_id)->toBe($merchant->id);
});

it('accepts credentials without an expiration date', function () {
    $credential = merchantApiLookupCredential(['expires_at' => null]);

    $result = merchantApiLookupService()->findValidCredential($credential->public_key);

    expect($result->is($credential))->toBeTrue()
        ->and($result->expires_at)->toBeNull();
});

it('accepts credentials with a future expiration date', function () {
    $credential = merchantApiLookupCredential([
        'expires_at' => now()->addHour(),
    ]);

    $result = merchantApiLookupService()->findValidCredential($credential->public_key);

    expect($result->is($credential))->toBeTrue()
        ->and($result->expires_at->toDateTimeString())->toBe('2026-01-01 13:00:00');
});

it('rejects an unknown public key', function () {
    expect(fn () => merchantApiLookupService()->findValidCredential('pf_test_pk_unknown'))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('rejects a revoked credential', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::REVOKED,
    ]);

    expect(fn () => merchantApiLookupService()->findValidCredential($credential->public_key))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('rejects an expired credential', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::EXPIRED,
    ]);

    expect(fn () => merchantApiLookupService()->findValidCredential($credential->public_key))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('rejects a credential with revoked_at populated even when status is active', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'revoked_at' => now(),
    ]);

    expect(fn () => merchantApiLookupService()->findValidCredential($credential->public_key))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('rejects a credential whose expires_at is in the past', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now()->subSecond(),
    ]);

    expect(fn () => merchantApiLookupService()->findValidCredential($credential->public_key))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('rejects a credential whose expires_at equals the current time', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now(),
    ]);

    expect(fn () => merchantApiLookupService()->findValidCredential($credential->public_key))
        ->toThrow(AuthenticationException::class, EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('throws the same exception type for all invalid credentials', function () {
    $revoked = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::REVOKED,
    ]);
    $expired = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::EXPIRED,
    ]);
    $revokedAt = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'revoked_at' => now(),
    ]);
    $pastExpiration = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now()->subSecond(),
    ]);
    $currentExpiration = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now(),
    ]);

    $publicKeys = [
        'pf_test_pk_unknown',
        $revoked->public_key,
        $expired->public_key,
        $revokedAt->public_key,
        $pastExpiration->public_key,
        $currentExpiration->public_key,
    ];

    foreach ($publicKeys as $publicKey) {
        $exception = captureLookupException(
            fn () => merchantApiLookupService()->findValidCredential($publicKey)
        );

        expect($exception)->toBeInstanceOf(AuthenticationException::class);
    }
});

it('uses the same generic exception message for all invalid credentials', function () {
    $revoked = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::REVOKED,
    ]);
    $expired = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::EXPIRED,
    ]);
    $revokedAt = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'revoked_at' => now(),
    ]);
    $pastExpiration = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now()->subSecond(),
    ]);
    $currentExpiration = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now(),
    ]);

    $publicKeys = [
        'pf_test_pk_unknown',
        $revoked->public_key,
        $expired->public_key,
        $revokedAt->public_key,
        $pastExpiration->public_key,
        $currentExpiration->public_key,
    ];

    foreach ($publicKeys as $publicKey) {
        $exception = captureLookupException(
            fn () => merchantApiLookupService()->findValidCredential($publicKey)
        );

        expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
    }
});

it('returns a valid credential belonging to another merchant', function () {
    $merchant = merchantApiLookupMerchant();
    $otherMerchant = merchantApiLookupMerchant();
    $foreignCredential = MerchantApiCredentials::factory()->forMerchant($otherMerchant)->create();

    $result = merchantApiLookupService()->findValidCredential($foreignCredential->public_key);

    expect($result->is($foreignCredential))->toBeTrue()
        ->and($result->merchant_detail_id)->toBe($otherMerchant->id)
        ->and($result->merchantDetail->is($otherMerchant))->toBeTrue()
        ->and($result->merchantDetail->is($merchant))->toBeFalse();
});

it('does not use the public key prefix to override the stored environment', function () {
    $liveCredentialWithTestPrefix = MerchantApiCredentials::factory()->live()->create([
        'public_key' => 'pf_test_pk_'.str_repeat('a', 64),
    ]);
    $testCredentialWithLivePrefix = MerchantApiCredentials::factory()->test()->create([
        'public_key' => 'pf_live_pk_'.str_repeat('b', 64),
    ]);

    $liveResult = merchantApiLookupService()
        ->findValidCredential($liveCredentialWithTestPrefix->public_key);
    $testResult = merchantApiLookupService()
        ->findValidCredential($testCredentialWithLivePrefix->public_key);

    expect($liveResult->environment)->toBe(ApiCredentialEnvironment::LIVE)
        ->and($testResult->environment)->toBe(ApiCredentialEnvironment::TEST);
});

it('logs credential_not_found when the public key does not exist', function () {
    $exception = captureLookupException(
        fn () => merchantApiLookupService()->findValidCredential('pf_test_pk_unknown')
    );

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context = []) {
            assertSafeAuthenticationLogContext($context);

            return ($context['reason'] ?? null) === 'credential_not_found';
        });

    expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('logs credential_revoked when the credential is revoked', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::REVOKED,
    ]);

    $exception = captureLookupException(
        fn () => merchantApiLookupService()->findValidCredential($credential->public_key)
    );

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context = []) use ($credential) {
            assertSafeAuthenticationLogContext($context, $credential->secret_key);

            return ($context['reason'] ?? null) === 'credential_revoked';
        });

    expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('logs credential_revoked when revoked_at is populated on an active credential', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'revoked_at' => now(),
    ]);

    $exception = captureLookupException(
        fn () => merchantApiLookupService()->findValidCredential($credential->public_key)
    );

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context = []) use ($credential) {
            assertSafeAuthenticationLogContext($context, $credential->secret_key);

            return ($context['reason'] ?? null) === 'credential_revoked';
        });

    expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('logs credential_expired when the credential status is expired', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::EXPIRED,
    ]);

    $exception = captureLookupException(
        fn () => merchantApiLookupService()->findValidCredential($credential->public_key)
    );

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context = []) use ($credential) {
            assertSafeAuthenticationLogContext($context, $credential->secret_key);

            return ($context['reason'] ?? null) === 'credential_expired';
        });

    expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
});

it('logs credential_expired when an active credential has a past expiration date', function () {
    $credential = merchantApiLookupCredential([
        'status' => ApiCredentialStatus::ACTIVE,
        'expires_at' => now()->subSecond(),
    ]);

    $exception = captureLookupException(
        fn () => merchantApiLookupService()->findValidCredential($credential->public_key)
    );

    Log::shouldHaveReceived('warning')
        ->once()
        ->withArgs(function (string $message, array $context = []) use ($credential) {
            assertSafeAuthenticationLogContext($context, $credential->secret_key);

            return ($context['reason'] ?? null) === 'credential_expired';
        });

    expect($exception?->getMessage())->toBe(EXPECTED_AUTH_EXCEPTION_MESSAGE);
});
