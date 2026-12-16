<?php

namespace Database\Factories;

use App\Enums\ApiCredentialEnvironment;
use App\Enums\ApiCredentialStatus;
use App\Models\MerchantApiCredentials;
use App\Models\MerchantDetail;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantApiCredentials>
 */
class MerchantApiCredentialsFactory extends Factory
{
    protected $model = MerchantApiCredentials::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_detail_id' => MerchantDetail::factory(),
            'name' => 'API Key - '.strtoupper(fake()->bothify('??????')),
            'replacement_for_id' => null,
            'environment' => ApiCredentialEnvironment::TEST,
            'public_key' => $this->publicKey(ApiCredentialEnvironment::TEST),
            'secret_key' => $this->secretKey(ApiCredentialEnvironment::TEST),
            'status' => ApiCredentialStatus::ACTIVE,
            'last_used_at' => null,
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }

    /**
     * Indicate that the credential belongs to a test environment.
     */
    public function test(): static
    {
        return $this->state(fn (array $attributes): array => [
            'environment' => ApiCredentialEnvironment::TEST,
            'public_key' => $this->publicKey(ApiCredentialEnvironment::TEST),
            'secret_key' => $this->secretKey(ApiCredentialEnvironment::TEST),
        ]);
    }

    /**
     * Indicate that the credential belongs to a live environment.
     */
    public function live(): static
    {
        return $this->state(fn (array $attributes): array => [
            'environment' => ApiCredentialEnvironment::LIVE,
            'public_key' => $this->publicKey(ApiCredentialEnvironment::LIVE),
            'secret_key' => $this->secretKey(ApiCredentialEnvironment::LIVE),
        ]);
    }

    /**
     * Attach the credential to an existing merchant.
     */
    public function forMerchant(MerchantDetail $merchant): static
    {
        return $this->state(fn (array $attributes): array => [
            'merchant_detail_id' => $merchant->id,
        ]);
    }

    /**
     * Indicate that the credential has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApiCredentialStatus::REVOKED,
            'revoked_at' => now(),
        ]);
    }

    /**
     * Indicate that the credential has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApiCredentialStatus::EXPIRED,
            'expires_at' => now()->subDay(),
        ]);
    }

    /**
     * Indicate that the credential replaces another credential.
     */
    public function replacementFor(MerchantApiCredentials $credential): static
    {
        return $this->state(fn (array $attributes): array => [
            'merchant_detail_id' => $credential->merchant_detail_id,
            'replacement_for_id' => $credential->id,
            'environment' => $credential->environment,
            'public_key' => $this->publicKey($credential->environment),
            'secret_key' => $this->secretKey($credential->environment),
        ]);
    }

    private function publicKey(ApiCredentialEnvironment $environment): string
    {
        return 'pf_'.$environment->value.'_pk_'.bin2hex(random_bytes(32));
    }

    private function secretKey(ApiCredentialEnvironment $environment): string
    {
        return 'pf_'.$environment->value.'_sk_'.bin2hex(random_bytes(32));
    }
}
