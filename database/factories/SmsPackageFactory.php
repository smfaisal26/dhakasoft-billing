<?php

namespace Database\Factories;

use App\Models\SmsPackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsPackage>
 */
class SmsPackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['name' => 'Starter', 'audience' => 'client', 'credits' => 1000, 'price' => 400, 'active' => true, 'sort' => 0];
    }

    public function forResellers(): static
    {
        return $this->state(['audience' => 'reseller']);
    }
}
