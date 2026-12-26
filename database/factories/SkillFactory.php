<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SkillCategory;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'name' => fake()->unique()->word(),
            'category' => fake()->randomElement(array_column(SkillCategory::cases(), 'value')),
            'proficiency' => null,
            'sort_order' => fake()->numberBetween(1, 50),
        ];
    }
}
