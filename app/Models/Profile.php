<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AvailabilityStatus;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'full_name',
    'headline',
    'bio',
    'location',
    'email',
    'phone',
    'github_url',
    'linkedin_url',
    'availability_status',
    'resume_pdf_path',
])]
class Profile extends Model
{
    /** @use HasFactory<ProfileFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'availability_status' => AvailabilityStatus::class,
        ];
    }

    /**
     * @return HasMany<Skill, $this>
     */
    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    /**
     * @return HasMany<Experience, $this>
     */
    public function experiences(): HasMany
    {
        return $this->hasMany(Experience::class);
    }

    /**
     * @return HasMany<Project, $this>
     */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    /**
     * @return HasMany<Education, $this>
     */
    public function educations(): HasMany
    {
        return $this->hasMany(Education::class);
    }

    public function resumeUrl(): ?string
    {
        if (! $this->resume_pdf_path || ! Storage::disk('public')->exists($this->resume_pdf_path)) {
            return null;
        }

        return route('resume.preview');
    }

    public function resumeDownloadUrl(): ?string
    {
        if (! $this->resume_pdf_path || ! Storage::disk('public')->exists($this->resume_pdf_path)) {
            return null;
        }

        return route('resume.download');
    }
}
