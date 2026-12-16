<?php

namespace App\Services;

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MerchantApiCredentialService
{
    private const MAX_RETRIES = 3;

    private function generateName(
        ApiCredentialEnvironment $environment
    ): string {
        $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));

        return "{$environment->label()} API Key - {$suffix}";
    }

    public function isPublicKeyCollision(QueryException $exception)
    {
        return ($exception->errorInfo[1] ?? null) === 1062
            && str_contains(
                $exception->getMessage(),
                'merchant_api_credentials_public_key_unique'
            );
    }

    public function create(
        MerchantDetail $merchant,
        ApiCredentialEnvironment $environment,
        ?string $name = null
    ): array {
        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                return DB::transaction(function () use (
                    $merchant,
                    $environment,
                    $name
                ) {
                    $publicKey = 'pf_'.$environment->value.'_pk_'.bin2hex(random_bytes(32));

                    $secretKey = 'pf_'.$environment->value.'_sk_'.bin2hex(random_bytes(32));

                    $credential = $merchant->apiCredentials()->create([
                        'name' => filled($name) ? $name : $this->generateName($environment),
                        'environment' => $environment,
                        'public_key' => $publicKey,
                        'secret_key' => $secretKey,
                        'status' => ApiCredentialStatus::ACTIVE,
                    ]);

                    return [
                        'credential' => $credential,
                        'secret_key' => $secretKey,
                    ];
                });
            } catch (QueryException $exception) {
                if (! $this->isPublicKeyCollision($exception)
                    || $attempt === self::MAX_RETRIES
                ) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to generate API Credentials');
    }

    public function rotate(
        MerchantDetail $merchant,
        int $credentailId,
        ?string $name = null
    ): array {
        for ($attempt = 1; $attempt <= self::MAX_RETRIES; $attempt++) {
            try {
                return DB::transaction(function () use (
                    $merchant,
                    $credentailId,
                    $name
                ) {
                    $oldCredentials = $merchant->apiCredentials()
                        ->whereKey($credentailId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    // Validate old credentials
                    if (
                        $oldCredentials->status !== ApiCredentialStatus::ACTIVE
                        || $oldCredentials->expires_at !== null
                        || $oldCredentials->revoked_at !== null
                    ) {
                        throw ValidationException::withMessages([
                            'credential' => 'This credential cannot be rotated',
                        ]);
                    }

                    if ($oldCredentials->replacement()->exists()) {
                        throw ValidationException::withMessages([
                            'credential' => 'This credential already has a replacement',
                        ]);
                    }

                    $publicKey = 'pf_'.$oldCredentials->environment->value.'_pk_'.bin2hex(random_bytes(32));

                    $secretKey = 'pf_'.$oldCredentials->environment->value.'_sk_'.bin2hex(random_bytes(32));

                    $oldCredentials->update([
                        'expires_at' => now()->addHours(24),
                    ]);

                    $credential = $merchant->apiCredentials()->create([
                        'name' => filled($name) ? $name : $this->generateName($oldCredentials->environment),
                        'replacement_for_id' => $oldCredentials->id,
                        'environment' => $oldCredentials->environment,
                        'public_key' => $publicKey,
                        'secret_key' => $secretKey,
                        'status' => ApiCredentialStatus::ACTIVE,
                    ]);

                    return [
                        'credential' => $credential,
                        'secret_key' => $secretKey,
                    ];
                });
            } catch (QueryException $exception) {
                if (! $this->isPublicKeyCollision($exception)
                    || $attempt === self::MAX_RETRIES
                ) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to rotate API Credentials');
    }

    public function revoke(
        MerchantDetail $merchant,
        int $credentialId
    ): MerchantApiCredentials {
        return DB::transaction(function () use ($merchant, $credentialId) {
            $credential = $merchant->apiCredentials()
                ->whereKey($credentialId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($credential->status === ApiCredentialStatus::REVOKED) {
                return $credential;
            }

            if ($credential->status === ApiCredentialStatus::EXPIRED) {
                throw ValidationException::withMessages([
                    'credential' => 'An expired credential cannot be revoked',
                ]);
            }

            $credential->update([
                'status' => ApiCredentialStatus::REVOKED,
                'revoked_at' => now(),
            ]);

            return $credential->refresh();
        });
    }

    public function findValidCredential(string $publicKey): MerchantApiCredentials
    {
        $credential = MerchantApiCredentials::query()
            ->where('public_key', $publicKey)
            ->first();

        if (! $credential) {
            Log::warning('API authentication failed', [
                'reason' => 'credential_not_found',
            ]);

            throw new AuthenticationException('Invalid API credentials.');
        }

        $reason = match (true) {
            $credential->status !== ApiCredentialStatus::ACTIVE => 'credential_'.$credential->status->value,

            $credential->revoked_at !== null => 'credential_revoked',

            $credential->expires_at !== null
                && $credential->expires_at->lessThanOrEqualTo(now()) => 'credential_expired',

            default => null,
        };

        if ($reason !== null) {
            Log::warning('API authentication failed', [
                'reason' => $reason,
                'credential_id' => $credential->id,
                'merchant_detail_id' => $credential->merchant_detail_id,
            ]);

            throw new AuthenticationException('Invalid API credentials.');
        }

        return $credential;
    }
}
