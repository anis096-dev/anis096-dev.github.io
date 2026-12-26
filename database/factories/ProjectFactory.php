<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ProjectCategory;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return [
            'profile_id' => Profile::factory(),
            'user_id' => User::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'category' => fake()->randomElement(array_column(ProjectCategory::cases(), 'value')),
            'short_summary' => fake()->sentence(),
            'case_study_markdown' => "## Problem\n\n".fake()->paragraph()."\n\n## Architecture\n\n".fake()->paragraph()."\n\n## Impact\n\n".fake()->paragraph(),
            'tech_stack' => ['PHP 8.4', 'Laravel 13', 'Livewire 4', 'MySQL'],
            'github_url' => 'https://github.com/anis096-dev/'.Str::slug($title),
            'live_demo_url' => null,
            'thumbnail_path' => null,
            'gallery_images' => null,
            'is_featured' => fake()->boolean(40),
            'sort_order' => fake()->numberBetween(1, 30),
        ];
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_featured' => true,
        ]);
    }
}
