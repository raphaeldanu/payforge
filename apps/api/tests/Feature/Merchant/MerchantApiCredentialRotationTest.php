<?php

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use App\Services\MerchantApiCredentialService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-01-01 12:00:00'));
});

function merchantApiRotationService(): MerchantApiCredentialService
{
    return app(MerchantApiCredentialService::class);
}

function merchantApiRotationMerchant(): MerchantDetail
{
    return MerchantDetail::factory()->create();
}

function merchantApiActiveCredential(
    MerchantDetail $merchant,
    ApiCredentialEnvironment $environment = ApiCredentialEnvironment::TEST,
    ?string $name = null,
): MerchantApiCredentials {
    return merchantApiRotationService()
        ->create($merchant, $environment, $name)['credential'];
}

it('creates exactly one replacement credential', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    merchantApiRotationService()->rotate($merchant, $old->id);

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($merchant->apiCredentials()->count())->toBe(2)
        ->and(MerchantApiCredentials::where('replacement_for_id', $old->id)->count())->toBe(1)
        ->and($old->fresh()->replacement)->not->toBeNull();
});

it('replacement belongs to the same merchant and environment', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::LIVE);

    $new = merchantApiRotationService()->rotate($merchant, $old->id)['credential'];

    expect($new->merchant_detail_id)->toBe($merchant->id)
        ->and($new->environment)->toBe(ApiCredentialEnvironment::LIVE)
        ->and($new->replacementFor->is($old))->toBeTrue();
});

it('generates new public and secret keys on rotation', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $new = merchantApiRotationService()->rotate($merchant, $old->id)['credential'];

    expect($new->public_key)
        ->not->toBe($old->public_key)
        ->toMatch('/^pf_test_pk_[0-9a-f]{64}$/')
        ->and($new->secret_key)
        ->not->toBe($old->secret_key)
        ->toMatch('/^pf_test_sk_[0-9a-f]{64}$/');
});

it('activates the replacement with no expiration or revocation', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $new = merchantApiRotationService()->rotate($merchant, $old->id)['credential'];

    expect($new->fresh()->status)->toBe(ApiCredentialStatus::ACTIVE)
        ->and($new->fresh()->expires_at)->toBeNull()
        ->and($new->fresh()->revoked_at)->toBeNull();
});

it('links the replacement to the old credential', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $new = merchantApiRotationService()->rotate($merchant, $old->id)['credential'];

    expect($new->fresh()->replacement_for_id)->toBe($old->id)
        ->and($old->fresh()->replacement()->first()->is($new))->toBeTrue()
        ->and($new->fresh()->replacementFor()->first()->is($old))->toBeTrue();
});

it('sets the old credential expiration to exactly 24 hours after rotation', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    merchantApiRotationService()->rotate($merchant, $old->id);

    expect($old->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 12:00:00');
});

it('keeps the old credential active during the grace period', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    merchantApiRotationService()->rotate($merchant, $old->id);

    expect($old->fresh()->status)->toBe(ApiCredentialStatus::ACTIVE)
        ->and($old->fresh()->revoked_at)->toBeNull();
});

it('leaves the old credential keys unchanged', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);
    $storedSecret = DB::table('merchant_api_credentials')->where('id', $old->id)->value('secret_key');

    merchantApiRotationService()->rotate($merchant, $old->id);

    expect($old->fresh()->public_key)->toBe($old->public_key)
        ->and(DB::table('merchant_api_credentials')->where('id', $old->id)->value('secret_key'))
        ->toBe($storedSecret);
});

it('returns the new plaintext secret separately from the replacement model', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $result = merchantApiRotationService()->rotate($merchant, $old->id);

    expect(array_keys($result))
        ->toEqualCanonicalizing(['credential', 'secret_key'])
        ->and($result['secret_key'])->toBeString()
        ->and($result['secret_key'])->toBe($result['credential']->secret_key);
});

it('stores the new secret encrypted in the database', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $result = merchantApiRotationService()->rotate($merchant, $old->id);
    $raw = DB::table('merchant_api_credentials')
        ->where('id', $result['credential']->id)
        ->value('secret_key');

    expect($raw)
        ->not->toBe($result['secret_key'])
        ->and(Crypt::decryptString($raw))->toBe($result['secret_key']);
});

it('uses a supplied replacement name', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $new = merchantApiRotationService()
        ->rotate($merchant, $old->id, 'Rotated Checkout Key')['credential'];

    expect($new->fresh()->name)->toBe('Rotated Checkout Key');
});

it('generates an automatic replacement name when the supplied name is empty', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);

    $new = merchantApiRotationService()->rotate($merchant, $old->id, '')['credential'];

    expect($new->fresh()->name)->toMatch('/^Test API Key - [0-9A-F]{6}$/');
});

it('does not modify other credentials belonging to the same merchant', function () {
    $merchant = merchantApiRotationMerchant();
    $target = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::TEST, 'Target');
    $sibling = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::TEST, 'Sibling');

    merchantApiRotationService()->rotate($merchant, $target->id);

    $sibling = $sibling->fresh();

    expect($sibling->name)->toBe('Sibling')
        ->and($sibling->status)->toBe(ApiCredentialStatus::ACTIVE)
        ->and($sibling->expires_at)->toBeNull()
        ->and($sibling->revoked_at)->toBeNull()
        ->and($sibling->replacement_for_id)->toBeNull()
        ->and($sibling->replacement)->toBeNull();
});

it('rotating a test credential does not affect live credentials', function () {
    $merchant = merchantApiRotationMerchant();
    $test = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::TEST);
    $live = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::LIVE);

    merchantApiRotationService()->rotate($merchant, $test->id);

    expect($live->fresh()->environment)->toBe(ApiCredentialEnvironment::LIVE)
        ->and($live->fresh()->status)->toBe(ApiCredentialStatus::ACTIVE)
        ->and($live->fresh()->expires_at)->toBeNull()
        ->and($live->fresh()->replacement_for_id)->toBeNull();
});

it('rotating a live credential does not affect test credentials', function () {
    $merchant = merchantApiRotationMerchant();
    $test = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::TEST);
    $live = merchantApiActiveCredential($merchant, ApiCredentialEnvironment::LIVE);

    $new = merchantApiRotationService()->rotate($merchant, $live->id)['credential'];

    expect($new->environment)->toBe(ApiCredentialEnvironment::LIVE)
        ->and($test->fresh()->status)->toBe(ApiCredentialStatus::ACTIVE)
        ->and($test->fresh()->expires_at)->toBeNull()
        ->and($test->fresh()->replacement_for_id)->toBeNull();
});

it('keeps expiration deadlines independent between credentials', function () {
    $merchant = merchantApiRotationMerchant();
    $first = merchantApiActiveCredential($merchant);
    $second = merchantApiActiveCredential($merchant);

    merchantApiRotationService()->rotate($merchant, $first->id);

    $this->travelTo(Carbon::parse('2026-01-01 14:00:00'));

    merchantApiRotationService()->rotate($merchant, $second->id);

    expect($first->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 12:00:00')
        ->and($second->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 14:00:00');
});

it('rejects rotation when the credential does not exist', function () {
    $merchant = merchantApiRotationMerchant();
    $unrelated = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, 999_999))
        ->toThrow(ModelNotFoundException::class);

    expect(MerchantApiCredentials::count())->toBe(1)
        ->and($unrelated->fresh()->expires_at)->toBeNull();
});

it('rejects rotation when the credential belongs to another merchant', function () {
    $merchant = merchantApiRotationMerchant();
    $otherMerchant = merchantApiRotationMerchant();
    $foreignCredential = merchantApiActiveCredential($otherMerchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $foreignCredential->id))
        ->toThrow(ModelNotFoundException::class);

    expect(MerchantApiCredentials::count())->toBe(1)
        ->and($foreignCredential->fresh()->expires_at)->toBeNull()
        ->and($foreignCredential->fresh()->replacement)->toBeNull()
        ->and($merchant->apiCredentials()->count())->toBe(0);
});

it('rejects rotation of a revoked credential', function () {
    $merchant = merchantApiRotationMerchant();
    $revoked = merchantApiActiveCredential($merchant);
    $revoked->update(['status' => ApiCredentialStatus::REVOKED]);
    $other = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $revoked->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($revoked->fresh()->expires_at)->toBeNull()
        ->and($revoked->fresh()->replacement)->toBeNull()
        ->and($other->fresh()->expires_at)->toBeNull();
});

it('rejects rotation of an expired credential', function () {
    $merchant = merchantApiRotationMerchant();
    $expired = merchantApiActiveCredential($merchant);
    $expired->update(['status' => ApiCredentialStatus::EXPIRED]);
    $other = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $expired->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($expired->fresh()->expires_at)->toBeNull()
        ->and($expired->fresh()->replacement)->toBeNull()
        ->and($other->fresh()->expires_at)->toBeNull();
});

it('rejects rotation when the credential already has an expiration', function () {
    $merchant = merchantApiRotationMerchant();
    $expiring = merchantApiActiveCredential($merchant);
    $expiring->update(['expires_at' => now()->addHour()]);
    $other = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $expiring->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($expiring->fresh()->expires_at->toDateTimeString())->toBe('2026-01-01 13:00:00')
        ->and($expiring->fresh()->replacement)->toBeNull()
        ->and($other->fresh()->expires_at)->toBeNull();
});

it('rejects rotation when the credential has been revoked', function () {
    $merchant = merchantApiRotationMerchant();
    $revoked = merchantApiActiveCredential($merchant);
    $revoked->update(['revoked_at' => now()]);
    $other = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $revoked->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($revoked->fresh()->expires_at)->toBeNull()
        ->and($revoked->fresh()->replacement)->toBeNull()
        ->and($other->fresh()->expires_at)->toBeNull();
});

it('rejects rotation when the credential already has a replacement', function () {
    $merchant = merchantApiRotationMerchant();
    $old = merchantApiActiveCredential($merchant);
    MerchantApiCredentials::factory()->forMerchant($merchant)->replacementFor($old)->create();
    $other = merchantApiActiveCredential($merchant);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $old->id))
        ->toThrow(ValidationException::class, 'This credential already has a replacement');

    expect(MerchantApiCredentials::count())->toBe(3)
        ->and($old->fresh()->expires_at)->toBeNull()
        ->and($old->fresh()->replacement()->count())->toBe(1)
        ->and($other->fresh()->expires_at)->toBeNull();
});

it('supports a replacement chain without changing earlier deadlines', function () {
    $merchant = merchantApiRotationMerchant();
    $a = merchantApiActiveCredential($merchant);

    $b = merchantApiRotationService()->rotate($merchant, $a->id)['credential'];

    $this->travelTo(Carbon::parse('2026-01-01 13:00:00'));

    $c = merchantApiRotationService()->rotate($merchant, $b->id)['credential'];

    expect($a->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 12:00:00')
        ->and($b->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 13:00:00')
        ->and($c->fresh()->expires_at)->toBeNull();

    expect($b->fresh()->replacement_for_id)->toBe($a->id)
        ->and($c->fresh()->replacement_for_id)->toBe($b->id)
        ->and($a->fresh()->replacement()->first()->is($b))->toBeTrue()
        ->and($b->fresh()->replacement()->first()->is($c))->toBeTrue();
});

it('rejects rotating a credential that was already rotated', function () {
    $merchant = merchantApiRotationMerchant();
    $a = merchantApiActiveCredential($merchant);

    merchantApiRotationService()->rotate($merchant, $a->id);

    expect(fn () => merchantApiRotationService()->rotate($merchant, $a->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and($a->fresh()->expires_at->toDateTimeString())->toBe('2026-01-02 12:00:00');
});

it('rejects a second rotation that uses a stale credential instance', function () {
    $merchant = merchantApiRotationMerchant();
    $a = merchantApiActiveCredential($merchant);
    $staleInstance = MerchantApiCredentials::findOrFail($a->id);

    $replacement = merchantApiRotationService()->rotate($merchant, $a->id)['credential'];

    expect(fn () => merchantApiRotationService()->rotate($merchant, $staleInstance->id))
        ->toThrow(ValidationException::class, 'This credential cannot be rotated');

    expect(MerchantApiCredentials::count())->toBe(2)
        ->and(MerchantApiCredentials::where('replacement_for_id', $a->id)->count())->toBe(1)
        ->and($a->fresh()->replacement()->first()->is($replacement))->toBeTrue();
});
