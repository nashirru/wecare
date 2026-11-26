<?php

namespace Database\Factories;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(8);

        return [
            'author_id' => User::factory(),
            'category_id' => Category::factory(),
            'title' => rtrim($title, '.'),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(5)),
            'excerpt' => fake()->paragraph(2),
            'body' => '<p>'.implode('</p><p>', [
                fake()->paragraph(),
                fake()->paragraph(),
                fake()->paragraph(),
                fake()->paragraph(),
            ]).'</p>',
            'featured_media_id' => Media::factory(),
            'image_caption' => fake()->sentence(6),
            'status' => PostStatus::Draft,
            'is_headline' => false,
            'headline_order' => null,
            'published_at' => null,
            'seo_title' => null,
            'seo_description' => null,
            'views' => fake()->numberBetween(0, 500),
            'legacy_wp_id' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Published,
            'published_at' => now()->subHours(fake()->numberBetween(1, 72)),
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Scheduled,
            'published_at' => now()->addDays(fake()->numberBetween(1, 7)),
        ]);
    }

    public function review(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PostStatus::Review,
            'published_at' => null,
        ]);
    }

    public function headline(int $order = 1): static
    {
        return $this->published()->state(fn (array $attributes) => [
            'is_headline' => true,
            'headline_order' => $order,
        ]);
    }
}
