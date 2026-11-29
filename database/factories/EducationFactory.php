<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EducationType;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Education>
 */
class EducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->numberBetween(2015, 2021);
        $type = fake()->randomElement(EducationType::cases());

        return [
            'profile_id' => Profile::factory(),
            'degree' => $type === EducationType::Degree ? fake()->randomElement(['Master\'s Degree', 'Bachelor\'s Degree']) : fake()->word(),
            'institution' => fake()->company(),
            'start_year' => $start,
            'end_year' => $start + fake()->numberBetween(1, 3),
            'coursework' => fake()->sentence(),
            'type' => $type,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
