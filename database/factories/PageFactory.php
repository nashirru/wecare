<?php

namespace Database\Factories;

use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(2), '.');

        return [
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'body' => '<p>'.implode('</p><p>', [
                fake()->paragraph(),
                fake()->paragraph(),
                fake()->paragraph(),
            ]).'</p>',
            'is_published' => true,
        ];
    }
}
