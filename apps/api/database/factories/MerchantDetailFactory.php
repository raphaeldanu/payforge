<?php

namespace Database\Factories;

use App\Enums\MerchantStatus;
use App\Models\Currency;
use App\Models\MerchantDetail;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<MerchantDetail>
 */
class MerchantDetailFactory extends Factory
{
    protected $model = MerchantDetail::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->merchant(),
            'public_id' => (string) Str::ulid(),
            'business_name' => fake()->company(),
            'legal_name' => fake()->company().' LLC',
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'website' => fake()->url(),
            'country_code' => 'US',
            'currency_id' => Currency::factory(),
            'status' => MerchantStatus::PENDING,
            'notes' => fake()->sentence(),
        ];
    }

    /**
     * Attach the detail to an existing merchant account.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->id,
            'email' => $user->email,
        ]);
    }

    /**
     * Set the merchant status.
     */
    public function withStatus(MerchantStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
        ]);
    }

    /**
     * Indicate that the merchant detail is inactive.
     */
    public function inactive(): static
    {
        return $this->withStatus(MerchantStatus::INACTIVE);
    }
}
