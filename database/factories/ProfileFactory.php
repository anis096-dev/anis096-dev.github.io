<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(),
            'headline' => 'Laravel Full Stack Developer',
            'bio' => fake()->paragraph(),
            'location' => fake()->city(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'github_url' => 'https://github.com/'.Str::slug(fake()->userName()),
            'linkedin_url' => 'https://www.linkedin.com/in/'.Str::slug(fake()->userName()),
            'availability_status' => AvailabilityStatus::OpenToWork,
            'resume_pdf_path' => null,
        ];
    }
}
