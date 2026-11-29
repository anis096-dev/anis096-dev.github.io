<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Experience>
 */
class ExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-6 years', '-2 years');
        $end = fake()->optional(0.6)->dateTimeBetween($start, 'now');

        return [
            'profile_id' => Profile::factory(),
            'role' => fake()->jobTitle(),
            'company' => fake()->company(),
            'location' => fake()->city().', Tunisia',
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end?->format('Y-m-d'),
            'is_current' => $end === null,
            'highlights' => [fake()->sentence(), fake()->sentence()],
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
}
