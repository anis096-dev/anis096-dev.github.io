<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\Experience;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Manage Experience')]
#[Layout('layouts.admin')]
class ExperienceManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $role = '';

    public string $company = '';

    public string $location = '';

    public string $startDate = '';

    public string $endDate = '';

    public bool $isCurrent = false;

    public string $highlightsInput = '';

    public int $sortOrder = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Experience::class);
    }

    public function create(): void
    {
        $this->authorize('create', Experience::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $experience = Experience::findOrFail($id);
        $this->authorize('update', $experience);

        $this->editingId = $experience->id;
        $this->role = $experience->role;
        $this->company = $experience->company;
        $this->location = $experience->location ?? '';
        $this->startDate = $experience->start_date?->format('Y-m-d') ?? '';
        $this->endDate = $experience->end_date?->format('Y-m-d') ?? '';
        $this->isCurrent = $experience->is_current;
        $this->highlightsInput = implode("\n", $experience->highlights ?? []);
        $this->sortOrder = $experience->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $experience = $this->editingId ? Experience::findOrFail($this->editingId) : new Experience;
        $this->authorize($this->editingId ? 'update' : 'create', $experience);

        $validated = $this->validate([
            'role' => ['required', 'string', 'max:255'],
            'company' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'startDate' => ['required', 'date'],
            'endDate' => ['nullable', 'date', 'after_or_equal:startDate'],
            'highlightsInput' => ['required', 'string'],
            'sortOrder' => ['required', 'integer', 'min:0'],
        ]);

        $experience->fill([
            'profile_id' => Profile::query()->value('id'),
            'role' => $validated['role'],
            'company' => $validated['company'],
            'location' => $validated['location'] ?: null,
            'start_date' => $validated['startDate'],
            'end_date' => $this->isCurrent ? null : ($validated['endDate'] ?: null),
            'is_current' => $this->isCurrent,
            'highlights' => $this->highlightsArray(),
            'sort_order' => $validated['sortOrder'],
        ])->save();

        $this->resetForm();
        $this->dispatch('experience-saved');
    }

    public function delete(int $id): void
    {
        $experience = Experience::findOrFail($id);
        $this->authorize('delete', $experience);
        $experience->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('experience-deleted');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    /**
     * @return array<int, string>
     */
    private function highlightsArray(): array
    {
        return array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $this->highlightsInput) ?: []),
            fn (string $item): bool => $item !== '',
        ));
    }

    private function resetForm(): void
    {
        $this->reset([
            'role', 'company', 'location', 'startDate', 'endDate',
            'isCurrent', 'highlightsInput', 'sortOrder',
        ]);
        $this->editingId = null;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.experience-manager', [
            'experiences' => Experience::query()->orderByDesc('start_date')->get(),
        ]);
    }
}
