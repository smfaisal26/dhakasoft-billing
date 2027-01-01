<?php

namespace Database\Factories;

use App\Models\FreeItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FreeItem>
 */
class FreeItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => FreeItem::SERVICE,
            'title' => fake()->unique()->sentence(3),
            'description' => fake()->sentence(),
            'active' => true,
        ];
    }

    public function download(): static
    {
        return $this->state(['type' => FreeItem::DOWNLOAD, 'file' => FreeItem::FOLDER.'/sample.pdf', 'file_name' => 'sample.pdf', 'file_size' => 2048]);
    }
}
