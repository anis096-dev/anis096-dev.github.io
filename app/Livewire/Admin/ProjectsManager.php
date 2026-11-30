<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\ProjectCategory;
use App\Models\Profile;
use App\Models\Project;
use App\Support\ProjectImageStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    /**
     * @var array<int, TemporaryUploadedFile>
     */
    public array $gallery = [];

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

        $this->discardUploads();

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
        $this->showForm = true;
    }

    public function save(): void
    {
        $project = $this->editingId ? Project::findOrFail($this->editingId) : new Project;
        $this->authorize($this->editingId ? 'update' : 'create', $project);

        $validated = $this->validate($this->validationRules());

        $slug = ($validated['slug'] ?? '') !== '' ? $validated['slug'] : Str::slug($validated['title']);

        if ($slug === '') {
            throw ValidationException::withMessages([
                'slug' => 'A valid slug could not be generated from the title.',
            ]);
        }

        $originalSlug = $project->slug ?? '';
        $thumbnailPath = ProjectImageStorage::relocatePath($project->thumbnail_path, $originalSlug, $slug);
        $galleryPaths = array_values(array_filter(array_map(
            fn (mixed $path): ?string => is_string($path)
                ? ProjectImageStorage::relocatePath($path, $originalSlug, $slug)
                : null,
            $project->gallery_images ?? [],
        ), fn (?string $path): bool => $path !== null));

        if ($this->thumbnail instanceof UploadedFile) {
            ProjectImageStorage::delete($thumbnailPath);
            $thumbnailPath = ProjectImageStorage::store($this->thumbnail, $slug, 'cover');
        }

        foreach ($this->gallery as $upload) {
            if ($upload instanceof UploadedFile) {
                $galleryPaths[] = ProjectImageStorage::store($upload, $slug, 'slide');
            }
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
            'gallery_images' => $galleryPaths,
            'is_featured' => $this->isFeatured,
            'sort_order' => $validated['sortOrder'],
        ])->save();

        $this->resetForm();
        $this->dispatch('project-saved');
    }

    /**
     * Discard a pending cover upload or delete the persisted cover image.
     */
    public function removeThumbnail(): void
    {
        if ($this->thumbnail instanceof UploadedFile) {
            if ($this->thumbnail instanceof TemporaryUploadedFile) {
                $this->thumbnail->delete();
            }

            $this->thumbnail = null;
        }

        if (! $this->editingId) {
            return;
        }

        $project = Project::findOrFail($this->editingId);
        $this->authorize('update', $project);

        ProjectImageStorage::delete($project->thumbnail_path);
        $project->update(['thumbnail_path' => null]);
    }

    /**
     * Remove one persisted gallery screenshot, including its file on disk.
     */
    public function removeGalleryImage(int $index): void
    {
        if (! $this->editingId) {
            return;
        }

        $project = Project::findOrFail($this->editingId);
        $this->authorize('update', $project);

        $images = $project->gallery_images ?? [];

        if (! array_key_exists($index, $images) || ! is_string($images[$index])) {
            return;
        }

        ProjectImageStorage::delete($images[$index]);
        unset($images[$index]);

        $project->update(['gallery_images' => array_values($images)]);
    }

    /**
     * Remove a screenshot that was selected but not saved yet.
     */
    public function removeGalleryUpload(int $index): void
    {
        if (! isset($this->gallery[$index])) {
            return;
        }

        $this->gallery[$index]->delete();
        unset($this->gallery[$index]);
        $this->gallery = array_values($this->gallery);
    }

    public function delete(int $id): void
    {
        $project = Project::findOrFail($id);
        $this->authorize('delete', $project);

        ProjectImageStorage::deleteProjectImages(
            $project->thumbnail_path,
            $project->gallery_images ?? [],
            $project->slug,
        );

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
     * @return array<string, array<int, mixed>>
     */
    private function validationRules(): array
    {
        $imageRules = [
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'max:'.ProjectImageStorage::MAX_FILE_SIZE_KB,
            'dimensions:min_width=320,min_height=180,max_width=8000,max_height=8000',
        ];

        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('projects', 'slug')->ignore($this->editingId)],
            'category' => ['required', Rule::in(array_map(fn (ProjectCategory $category): string => $category->value, ProjectCategory::cases()))],
            'shortSummary' => ['required', 'string', 'max:500'],
            'caseStudyMarkdown' => ['required', 'string', 'min:20'],
            'techStackInput' => ['required', 'string'],
            'githubUrl' => ['nullable', 'url', 'max:255'],
            'liveDemoUrl' => ['nullable', 'url', 'max:255'],
            'thumbnail' => array_merge(['nullable'], $imageRules),
            'gallery' => ['nullable', 'array', 'max:30'],
            'gallery.*' => $imageRules,
            'sortOrder' => ['required', 'integer', 'min:0'],
        ];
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
        $this->discardUploads();
        $this->category = ProjectCategory::cases()[0]->value;
        $this->editingId = null;
        $this->showForm = false;
        $this->resetValidation();
    }

    private function discardUploads(): void
    {
        if ($this->thumbnail instanceof TemporaryUploadedFile) {
            $this->thumbnail->delete();
        }

        foreach ($this->gallery as $upload) {
            if ($upload instanceof TemporaryUploadedFile) {
                $upload->delete();
            }
        }

        $this->thumbnail = null;
        $this->gallery = [];
    }

    public function render(): View
    {
        return view('livewire.admin.projects-manager', [
            'projects' => Project::query()->ordered()->get(),
            'categories' => array_map(fn (ProjectCategory $category): string => $category->value, ProjectCategory::cases()),
            'editingProject' => $this->editingId ? Project::find($this->editingId) : null,
        ]);
    }
}
