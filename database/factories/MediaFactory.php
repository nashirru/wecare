<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Media>
 */
class MediaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'uploads/'.Str::uuid().'.webp',
            'alt' => fake()->sentence(5),
            'mime' => 'image/webp',
            'size' => fake()->numberBetween(15000, 350000),
            'width' => 1200,
            'height' => 675,
            'uploaded_by' => User::factory(),
        ];
    }
}
