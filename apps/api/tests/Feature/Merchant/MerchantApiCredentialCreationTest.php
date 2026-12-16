<?php

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use App\Services\MerchantApiCredentialService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

uses(RefreshDatabase::class);

function merchantApiCredentialMerchant(array $attributes = []): MerchantDetail
{
    return MerchantDetail::factory()->create($attributes);
}

function merchantApiCredentialService(): MerchantApiCredentialService
{
    return app(MerchantApiCredentialService::class);
}

/**
 * Build a QueryException that looks like a MySQL duplicate entry for the public key index.
 */
function merchantApiCredentialPublicKeyCollision(): QueryException
{
    $message = 'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '
        ."'pf_test_pk_collision' for key 'merchant_api_credentials_public_key_unique'";

    $previous = new PDOException($message, 1062);
    $previous->errorInfo = [23000, 1062, $message];

    return new QueryException(
        'mysql',
        'insert into `merchant_api_credentials` (`public_key`) values (?)',
        ['pf_test_pk_collision'],
        $previous,
    );
}

/**
 * Build a QueryException that is unrelated to a public key collision.
 */
function merchantApiCredentialUnrelatedDatabaseError(): QueryException
{
    $previous = new PDOException('SQLSTATE[HY000]: General error: 2006 MySQL server has gone away', 2006);
    $previous->errorInfo = [2006, 'MySQL server has gone away', 2006];

    return new QueryException(
        'mysql',
        'insert into `merchant_api_credentials` (`public_key`) values (?)',
        ['pf_test_pk_collision'],
        $previous,
    );
}

dataset('credential environments', [
    'test' => [ApiCredentialEnvironment::TEST, 'test'],
    'live' => [ApiCredentialEnvironment::LIVE, 'live'],
]);

it('creates a credential associated with the correct merchant', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);

    expect($result['credential'])
        ->toBeInstanceOf(MerchantApiCredentials::class)
        ->and($result['credential']->exists)->toBeTrue()
        ->and($result['credential']->merchant_detail_id)->toBe($merchant->id)
        ->and($result['credential']->merchantDetail->is($merchant))->toBeTrue();
});

it('generates the public and secret key format for each environment', function (
    ApiCredentialEnvironment $environment,
    string $prefix,
) {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, $environment);

    expect($result['credential']->public_key)
        ->toMatch("/^pf_{$prefix}_pk_[0-9a-f]{64}$/")
        ->and($result['secret_key'])
        ->toMatch("/^pf_{$prefix}_sk_[0-9a-f]{64}$/");
})->with('credential environments');

it('generates different public and secret keys', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);

    expect($result['credential']->public_key)->not->toBe($result['secret_key']);
});

it('both keys use the environment prefix', function (
    ApiCredentialEnvironment $environment,
    string $prefix,
) {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, $environment);

    expect($result['credential']->public_key)
        ->toStartWith("pf_{$prefix}_pk_")
        ->and($result['secret_key'])
        ->toStartWith("pf_{$prefix}_sk_");
})->with('credential environments');

it('stores the public key in plaintext', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);
    $raw = DB::table('merchant_api_credentials')->where('id', $result['credential']->id)->first();

    expect($raw->public_key)->toBe($result['credential']->public_key);
});

it('stores the secret key encrypted in the database', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);
    $raw = DB::table('merchant_api_credentials')->where('id', $result['credential']->id)->first();

    expect($raw->secret_key)
        ->not->toBe($result['secret_key'])
        ->and(Crypt::decryptString($raw->secret_key))->toBe($result['secret_key']);
});

it('decrypts the secret key when retrieving the model', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);
    $credential = MerchantApiCredentials::findOrFail($result['credential']->id);

    expect($credential->secret_key)->toBe($result['secret_key']);
});

it('returns the plaintext secret separately from the credential model', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);

    expect(array_keys($result))
        ->toEqualCanonicalizing(['credential', 'secret_key'])
        ->and($result['secret_key'])->toBeString()
        ->and($result['secret_key'])->toBe($result['credential']->secret_key);
});

it('does not expose the secret key when serialized to json', function () {
    $merchant = merchantApiCredentialMerchant();

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);
    $serialized = json_decode($result['credential']->toJson(), true);

    expect($serialized)
        ->not->toHaveKey('secret_key')
        ->and($serialized)->toHaveKey('public_key')
        ->and($result['credential']->toArray())->not->toHaveKey('secret_key');
});

it('sets the environment and initial status', function (ApiCredentialEnvironment $environment, string $prefix) {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()->create($merchant, $environment)['credential'];

    expect($credential->fresh()->environment)->toBe($environment)
        ->and($credential->fresh()->status)->toBe(ApiCredentialStatus::ACTIVE);
})->with('credential environments');

it('leaves optional timestamps and the replacement reference null', function () {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST)['credential'];

    expect($credential->fresh()->expires_at)->toBeNull()
        ->and($credential->fresh()->revoked_at)->toBeNull()
        ->and($credential->fresh()->last_used_at)->toBeNull()
        ->and($credential->fresh()->replacement_for_id)->toBeNull();
});

it('uses a supplied custom name', function () {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()
        ->create($merchant, ApiCredentialEnvironment::TEST, 'Checkout Production Key')['credential'];

    expect($credential->fresh()->name)->toBe('Checkout Production Key');
});

it('does not replace a valid custom name with an automatic name', function () {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()
        ->create($merchant, ApiCredentialEnvironment::TEST, 'Merchant Supplied Name')['credential'];

    expect($credential->fresh()->name)
        ->toBe('Merchant Supplied Name')
        ->not->toMatch('/^Test API Key - [0-9A-F]{6}$/');
});

it('generates an automatic name when the supplied name is null', function () {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()
        ->create($merchant, ApiCredentialEnvironment::TEST, null)['credential'];

    expect($credential->fresh()->name)->toMatch('/^Test API Key - [0-9A-F]{6}$/');
});

it('generates an automatic name when the supplied name is empty', function () {
    $merchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()
        ->create($merchant, ApiCredentialEnvironment::TEST, '')['credential'];

    expect($credential->fresh()->name)->toMatch('/^Test API Key - [0-9A-F]{6}$/');
});

it('generates an automatic name with the environment label and a six character suffix', function (
    ApiCredentialEnvironment $environment,
    string $prefix,
) {
    $merchant = merchantApiCredentialMerchant();
    $label = $environment === ApiCredentialEnvironment::TEST ? 'Test' : 'Live';

    $credential = merchantApiCredentialService()
        ->create($merchant, $environment, null)['credential'];

    expect($credential->fresh()->name)
        ->toMatch("/^{$label} API Key - [0-9A-F]{6}$/");
})->with('credential environments');

it('does not associate a credential with another merchant', function () {
    $merchant = merchantApiCredentialMerchant();
    $otherMerchant = merchantApiCredentialMerchant();

    $credential = merchantApiCredentialService()
        ->create($merchant, ApiCredentialEnvironment::TEST)['credential'];

    expect($credential->merchant_detail_id)->toBe($merchant->id)
        ->and($credential->merchant_detail_id)->not->toBe($otherMerchant->id)
        ->and($otherMerchant->apiCredentials()->count())->toBe(0);
});

it('stores test and live credentials with their respective environments', function () {
    $merchant = merchantApiCredentialMerchant();
    $service = merchantApiCredentialService();

    $test = $service->create($merchant, ApiCredentialEnvironment::TEST)['credential'];
    $live = $service->create($merchant, ApiCredentialEnvironment::LIVE)['credential'];

    expect($test->fresh()->environment)->toBe(ApiCredentialEnvironment::TEST)
        ->and($live->fresh()->environment)->toBe(ApiCredentialEnvironment::LIVE);
});

it('allows multiple credentials for the same merchant and environment', function () {
    $merchant = merchantApiCredentialMerchant();
    $service = merchantApiCredentialService();

    $first = $service->create($merchant, ApiCredentialEnvironment::TEST)['credential'];
    $second = $service->create($merchant, ApiCredentialEnvironment::TEST)['credential'];

    expect($merchant->apiCredentials()->count())->toBe(2)
        ->and($first->id)->not->toBe($second->id)
        ->and($first->public_key)->not->toBe($second->public_key);
});

it('database unique constraint prevents duplicate public keys', function () {
    $merchant = merchantApiCredentialMerchant();
    $existing = MerchantApiCredentials::factory()->forMerchant($merchant)->create();

    expect(fn () => MerchantApiCredentials::factory()
        ->forMerchant($merchant)
        ->create(['public_key' => $existing->public_key]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('recognizes a public key collision from a query exception', function () {
    $service = merchantApiCredentialService();

    expect($service->isPublicKeyCollision(merchantApiCredentialPublicKeyCollision()))->toBeTrue()
        ->and($service->isPublicKeyCollision(merchantApiCredentialUnrelatedDatabaseError()))->toBeFalse();
});

it('does not treat a duplicate index error without the public key index as a collision', function () {
    $message = "SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry '1' for key 'merchant_api_credentials_replacement_for_id_unique'";
    $previous = new PDOException($message, 1062);
    $previous->errorInfo = [23000, 1062, $message];

    $exception = new QueryException('mysql', 'insert into `merchant_api_credentials`', [], $previous);

    expect(merchantApiCredentialService()->isPublicKeyCollision($exception))->toBeFalse();
});

it('retries creation when a generated public key collides', function () {
    $merchant = merchantApiCredentialMerchant();
    $remainingFailures = 1;
    $attempts = 0;

    Event::listen('eloquent.creating: '.MerchantApiCredentials::class, function () use (&$remainingFailures, &$attempts) {
        $attempts++;

        if ($remainingFailures > 0) {
            $remainingFailures--;

            throw merchantApiCredentialPublicKeyCollision();
        }
    });

    $result = merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST);

    expect($attempts)->toBe(2)
        ->and($result['credential']->exists)->toBeTrue()
        ->and($result['credential']->public_key)->toMatch('/^pf_test_pk_[0-9a-f]{64}$/')
        ->and(MerchantApiCredentials::count())->toBe(1);
});

it('throws when public key collisions exhaust the retry budget', function () {
    $merchant = merchantApiCredentialMerchant();
    $attempts = 0;

    Event::listen('eloquent.creating: '.MerchantApiCredentials::class, function () use (&$attempts) {
        $attempts++;

        throw merchantApiCredentialPublicKeyCollision();
    });

    expect(fn () => merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST))
        ->toThrow(QueryException::class, 'merchant_api_credentials_public_key_unique');

    expect($attempts)->toBe(3)
        ->and(MerchantApiCredentials::count())->toBe(0);
});

it('does not retry unrelated database errors', function () {
    $merchant = merchantApiCredentialMerchant();
    $attempts = 0;

    Event::listen('eloquent.creating: '.MerchantApiCredentials::class, function () use (&$attempts) {
        $attempts++;

        throw merchantApiCredentialUnrelatedDatabaseError();
    });

    expect(fn () => merchantApiCredentialService()->create($merchant, ApiCredentialEnvironment::TEST))
        ->toThrow(QueryException::class, 'MySQL server has gone away');

    expect($attempts)->toBe(1)
        ->and(MerchantApiCredentials::count())->toBe(0);
});
