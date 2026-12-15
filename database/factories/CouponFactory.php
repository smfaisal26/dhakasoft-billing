<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Coupon>
 */
class CouponFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('SAVE##??')),
            'type' => 'percent',
            'value' => 20,
            'applies_to' => 'all',
            'recurring' => false,
            'max_uses' => null,
            'uses' => 0,
            'expires_at' => null,
            'active' => true,
        ];
    }

    public function fixed(float $amount): static
    {
        return $this->state(['type' => 'fixed', 'value' => $amount]);
    }

    public function recurring(): static
    {
        return $this->state(['recurring' => true]);
    }
}
