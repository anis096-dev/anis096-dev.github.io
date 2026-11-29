<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\ProjectCategory;
use App\Models\Profile;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Manage Projects')]
#[Layout('layouts.admin')]
class ProjectsManager extends Component
{
    use WithFileUploads;

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $title = '';

    public string $slug = '';

    public string $category = '';

    public string $shortSummary = '';

    public string $caseStudyMarkdown = '';

    public string $techStackInput = '';

    public string $githubUrl = '';

    public string $liveDemoUrl = '';

    public ?TemporaryUploadedFile $thumbnail = null;

    public bool $isFeatured = false;

    public int $sortOrder = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Project::class);
        $this->category = ProjectCategory::cases()[0]->value;
    }

    public function create(): void
    {
        $this->authorize('create', Project::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $project = Project::findOrFail($id);
        $this->authorize('update', $project);

        $this->editingId = $project->id;
        $this->title = $project->title;
        $this->slug = $project->slug;
        $this->category = $project->category->value;
        $this->shortSummary = $project->short_summary;
        $this->caseStudyMarkdown = $project->case_study_markdown;
        $this->techStackInput = implode(', ', $project->tech_stack ?? []);
        $this->githubUrl = $project->github_url ?? '';
        $this->liveDemoUrl = $project->live_demo_url ?? '';
        $this->isFeatured = $project->is_featured;
        $this->sortOrder = $project->sort_order;
        $this->thumbnail = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $project = $this->editingId ? Project::findOrFail($this->editingId) : new Project;
        $this->authorize($this->editingId ? 'update' : 'create', $project);

        $validated = $this->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('projects', 'slug')->ignore($this->editingId)],
            'category' => ['required', Rule::in(array_map(fn (ProjectCategory $category): string => $category->value, ProjectCategory::cases()))],
            'shortSummary' => ['required', 'string', 'max:500'],
            'caseStudyMarkdown' => ['required', 'string', 'min:20'],
            'techStackInput' => ['required', 'string'],
            'githubUrl' => ['nullable', 'url', 'max:255'],
            'liveDemoUrl' => ['nullable', 'url', 'max:255'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'sortOrder' => ['required', 'integer', 'min:0'],
        ]);

        $slug = $this->slug !== '' ? $this->slug : Str::slug($this->title);
        $thumbnailPath = $project->thumbnail_path;

        if ($this->thumbnail instanceof TemporaryUploadedFile) {
            if ($thumbnailPath) {
                Storage::disk('public')->delete($thumbnailPath);
            }

            $thumbnailPath = $this->thumbnail->store('projects', 'public');
        }

        $project->fill([
            'profile_id' => Profile::query()->value('id'),
            'user_id' => auth()->id(),
            'title' => $validated['title'],
            'slug' => $slug,
            'category' => $validated['category'],
            'short_summary' => $validated['shortSummary'],
            'case_study_markdown' => $validated['caseStudyMarkdown'],
            'tech_stack' => $this->techStackArray(),
            'github_url' => $validated['githubUrl'] ?: null,
            'live_demo_url' => $validated['liveDemoUrl'] ?: null,
            'thumbnail_path' => $thumbnailPath,
            'is_featured' => $this->isFeatured,
            'sort_order' => $validated['sortOrder'],
        ])->save();

        $this->resetForm();
        $this->dispatch('project-saved');
    }

    public function delete(int $id): void
    {
        $project = Project::findOrFail($id);
        $this->authorize('delete', $project);

        if ($project->thumbnail_path) {
            Storage::disk('public')->delete($project->thumbnail_path);
        }

        $project->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('project-deleted');
    }

    public function move(int $id, string $direction): void
    {
        $project = Project::findOrFail($id);
        $this->authorize('update', $project);

        $neighbor = Project::query()
            ->when($direction === 'up', fn ($query) => $query->where('sort_order', '<', $project->sort_order)->orderByDesc('sort_order'))
            ->when($direction === 'down', fn ($query) => $query->where('sort_order', '>', $project->sort_order)->orderBy('sort_order'))
            ->first();

        if (! $neighbor) {
            return;
        }

        $currentOrder = $project->sort_order;
        $project->update(['sort_order' => $neighbor->sort_order]);
        $neighbor->update(['sort_order' => $currentOrder]);

        $this->dispatch('project-ordered');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /**
     * @return array<int, string>
     */
    private function techStackArray(): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $this->techStackInput)),
            fn (string $item): bool => $item !== '',
        ));
    }

    private function resetForm(): void
    {
        $this->reset([
            'title', 'slug', 'shortSummary', 'caseStudyMarkdown', 'techStackInput',
            'githubUrl', 'liveDemoUrl', 'isFeatured', 'sortOrder',
        ]);
        $this->category = ProjectCategory::cases()[0]->value;
        $this->editingId = null;
        $this->thumbnail = null;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.projects-manager', [
            'projects' => Project::query()->ordered()->get(),
            'categories' => array_map(fn (ProjectCategory $category): string => $category->value, ProjectCategory::cases()),
        ]);
    }
}
