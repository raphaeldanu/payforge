<?php

namespace Database\Factories;

use App\Enums\CurrencyStatus;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->words(2, true).' Currency',
            'symbol' => fake()->randomElement(['$', '€', '£', '¥', 'Rp']),
            'minor_unit' => 2,
            'status' => CurrencyStatus::ACTIVE,
        ];
    }

    /**
     * Indicate that the currency is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CurrencyStatus::INACTIVE,
        ]);
    }
}
