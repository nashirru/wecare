<?php

namespace Database\Factories;

use App\Models\Redirect;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Redirect>
 */
class RedirectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'from_path' => '/lama-'.Str::lower(Str::random(6)),
            'to_path' => '/baru-'.Str::lower(Str::random(6)),
            'code' => 301,
        ];
    }
}
