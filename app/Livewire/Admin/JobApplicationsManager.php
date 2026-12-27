<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\JobApplication;
use App\Services\AiJobTailorService;
use App\Services\LocalMatchScoreService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('AI Job Match & CV Builder')]
#[Layout('layouts.admin')]
class JobApplicationsManager extends Component
{
    public ?int $editingId = null;

    #[Validate(['required', 'string', 'max:255'])]
    public string $companyName = '';

    #[Validate(['required', 'string', 'max:255'])]
    public string $jobTitle = '';

    #[Validate(['required', 'string', 'min:20'])]
    public string $jobDescription = '';

    public string $selectedTemplate = 'ats-classic';

    public string $coverLetter = '';

    public string $status = 'saved';

    public string $companySummary = '';

    public bool $isGenerating = false;

    public bool $hasGenerated = false;

    public bool $showForm = false;

    public ?string $successMessage = null;

    public ?string $errorMessage = null;

    /**
     * Local match result passed to the Alpine match widget.
     *
     * @var array<string, mixed>
     */
    public array $matchResult = [
        'score' => 0,
        'matched_skills' => [],
        'missing_skills' => [],
        'has_data' => false,
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', JobApplication::class);
        $this->refreshLocalMatch();
    }

    public function updatedJobDescription(): void
    {
        $this->refreshLocalMatch();
    }

    public function create(): void
    {
        $this->authorize('create', JobApplication::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $application = JobApplication::findOrFail($id);
        $this->authorize('update', $application);

        $this->editingId = $application->id;
        $this->companyName = $application->company_name;
        $this->jobTitle = $application->job_title;
        $this->jobDescription = $application->job_description;
        $this->selectedTemplate = $application->selected_template ?: 'ats-classic';
        $this->coverLetter = (string) $application->cover_letter;
        $this->status = $application->status ?: 'saved';
        $this->companySummary = (string) $application->company_summary;
        $this->hasGenerated = $application->hasGeneratedCv();

        $this->successMessage = null;
        $this->errorMessage = null;
        $this->showForm = true;
        $this->refreshLocalMatch();
    }

    public function save(): void
    {
        $application = $this->editingId ? JobApplication::findOrFail($this->editingId) : new JobApplication;
        $this->authorize($this->editingId ? 'update' : 'create', $application);

        $this->jobDescription = trim($this->jobDescription);

        $validated = $this->validate();

        $application->fill([
            'company_name' => $validated['companyName'],
            'job_title' => $validated['jobTitle'],
            'job_description' => $validated['jobDescription'],
            'selected_template' => $this->selectedTemplate,
            'cover_letter' => $this->coverLetter !== '' ? $this->coverLetter : null,
            'status' => $this->status,
            'company_summary' => $this->companySummary !== '' ? $this->companySummary : null,
        ]);
        $application->save();

        $this->editingId = $application->id;
        $this->successMessage = 'Application saved successfully.';
        $this->errorMessage = null;
    }

    public function generate(AiJobTailorService $tailorService): void
    {
        $application = $this->editingId ? JobApplication::findOrFail($this->editingId) : new JobApplication;
        $this->authorize($this->editingId ? 'update' : 'create', $application);

        $this->jobDescription = trim($this->jobDescription);

        $validated = $this->validate();

        $this->errorMessage = null;
        $this->successMessage = null;

        try {
            $result = $tailorService->tailor(
                $validated['companyName'],
                $validated['jobTitle'],
                $validated['jobDescription'],
            );
        } catch (\Throwable $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $cvData = [
            'headline' => $result['headline'] ?? '',
            'summary' => $result['summary'] ?? '',
            'matched_skills' => $this->normalizeStringList($result['matched_skills'] ?? []),
            'tailored_experiences' => $result['tailored_experiences'] ?? [],
            'relevant_projects' => $result['relevant_projects'] ?? [],
        ];

        $application->fill([
            'company_name' => $validated['companyName'],
            'job_title' => $validated['jobTitle'],
            'job_description' => $validated['jobDescription'],
            'selected_template' => $this->selectedTemplate,
            'generated_cv_data' => $cvData,
            'cover_letter' => $result['cover_letter'] ?? '',
            'company_summary' => $result['company_summary'] ?? null,
            'status' => $application->status ?: $this->status,
        ]);
        $application->save();

        $this->editingId = $application->id;
        $this->coverLetter = (string) ($result['cover_letter'] ?? '');
        $this->companySummary = (string) ($result['company_summary'] ?? '');
        $this->hasGenerated = true;
        $this->successMessage = 'Tailored CV and cover letter generated.';
    }

    public function updateStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, JobApplication::STATUSES)) {
            return;
        }

        $application = JobApplication::findOrFail($id);
        $this->authorize('update', $application);

        $application->update(['status' => $status]);

        if ($this->editingId === $id) {
            $this->status = $status;
        }
    }

    public function updatedSelectedTemplate(string $value): void
    {
        $this->switchTemplate($value);
    }

    public function switchTemplate(string $template): void
    {
        if (array_key_exists($template, JobApplication::TEMPLATES)) {
            $this->selectedTemplate = $template;
        }

        // Persist the template on the currently-loaded application so the live
        // preview iframe and PDF download immediately reflect the new selection.
        if ($this->editingId) {
            $application = JobApplication::find($this->editingId);

            if ($application) {
                $this->authorize('update', $application);
                $application->update(['selected_template' => $this->selectedTemplate]);
            }
        }
    }

    public function delete(int $id): void
    {
        $application = JobApplication::findOrFail($id);
        $this->authorize('delete', $application);
        $application->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->successMessage = 'Application deleted.';
        $this->errorMessage = null;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /**
     * Recompute the last saved application's local match against the current
     * job description (called on save so results are portable).
     */
    public function refreshLocalMatch(): void
    {
        $this->matchResult = app(LocalMatchScoreService::class)->score($this->jobDescription);
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId', 'companyName', 'jobTitle', 'jobDescription', 'selectedTemplate',
            'coverLetter', 'status', 'companySummary', 'hasGenerated', 'successMessage', 'errorMessage',
        ]);
        $this->selectedTemplate = 'ats-classic';
        $this->status = 'saved';
        $this->showForm = false;
        $this->resetValidation();
        $this->refreshLocalMatch();
    }

    /**
     * @param  mixed  $values
     * @return array<int, string>
     */
    private function normalizeStringList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $normalized = [];
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                $normalized[] = trim($value);
            } elseif (is_array($value) && isset($value['name']) && is_string($value['name'])) {
                $normalized[] = trim($value['name']);
            }
        }

        return array_values(array_unique($normalized));
    }

    public function render(): View
    {
        $applications = JobApplication::query()->latestFirst()->get();

        $currentApplication = null;
        if ($this->editingId) {
            $currentApplication = JobApplication::find($this->editingId);
        }

        return view('livewire.admin.job-applications-manager', [
            'applications' => $applications,
            'templates' => JobApplication::TEMPLATES,
            'statuses' => JobApplication::STATUSES,
            'previewApplication' => $currentApplication,
            'previewUrl' => $currentApplication
                ? route('admin.job-applications.preview', $currentApplication)
                : null,
            'pdfUrl' => $currentApplication
                ? route('admin.job-applications.pdf', $currentApplication)
                : null,
        ]);
    }
}
