<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\AvailabilityStatus;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Profile Settings')]
#[Layout('layouts.admin')]
class ProfileSettings extends Component
{
    use WithFileUploads;

    public string $fullName = '';

    public string $headline = '';

    public string $bio = '';

    public string $location = '';

    public string $email = '';

    public string $phone = '';

    public string $githubUrl = '';

    public string $linkedinUrl = '';

    public string $availabilityStatus = '';

    public ?TemporaryUploadedFile $resume = null;

    public bool $saved = false;

    public function mount(): void
    {
        $this->authorize('viewAny', Profile::class);

        $profile = Profile::query()->first();

        if ($profile) {
            $this->authorize('update', $profile);

            $this->fullName = $profile->full_name;
            $this->headline = $profile->headline;
            $this->bio = $profile->bio;
            $this->location = $profile->location;
            $this->email = $profile->email;
            $this->phone = $profile->phone ?? '';
            $this->githubUrl = $profile->github_url ?? '';
            $this->linkedinUrl = $profile->linkedin_url ?? '';
            $this->availabilityStatus = $profile->availability_status->value;
        } else {
            $this->availabilityStatus = AvailabilityStatus::OpenToWork->value;
        }
    }

    public function save(): void
    {
        $profile = Profile::query()->firstOrNew([]);
        $this->authorize($profile->exists ? 'update' : 'create', $profile);

        $validated = $this->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'headline' => ['required', 'string', 'max:255'],
            'bio' => ['required', 'string', 'min:20'],
            'location' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('profiles', 'email')->ignore($profile->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'githubUrl' => ['nullable', 'url', 'max:255'],
            'linkedinUrl' => ['nullable', 'url', 'max:255'],
            'availabilityStatus' => ['required', 'in:'.implode(',', array_map(fn (AvailabilityStatus $status): string => $status->value, AvailabilityStatus::cases()))],
            'resume' => ['nullable', 'mimes:pdf', 'max:5120'],
        ]);

        $resumePath = $profile->resume_pdf_path;

        if ($this->resume instanceof TemporaryUploadedFile) {
            $storedPath = $this->resume->store('resumes', 'public');

            if ($storedPath === false || ! Storage::disk('public')->exists($storedPath)) {
                $this->addError('resume', 'The resume could not be uploaded. Please try again.');

                return;
            }

            if ($resumePath && Storage::disk('public')->exists($resumePath)) {
                Storage::disk('public')->delete($resumePath);
            }

            $resumePath = $storedPath;
        }

        $profile->fill([
            'full_name' => $validated['fullName'],
            'headline' => $validated['headline'],
            'bio' => $validated['bio'],
            'location' => $validated['location'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?: null,
            'github_url' => $validated['githubUrl'] ?: null,
            'linkedin_url' => $validated['linkedinUrl'] ?: null,
            'availability_status' => $validated['availabilityStatus'],
            'resume_pdf_path' => $resumePath,
        ])->save();

        $this->resume = null;
        $this->saved = true;
        $this->dispatch('profile-saved');
    }

    public function render(): View
    {
        return view('livewire.admin.profile-settings', [
            'statuses' => array_map(fn (AvailabilityStatus $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
            ], AvailabilityStatus::cases()),
            'profile' => Profile::query()->first(),
        ]);
    }
}
