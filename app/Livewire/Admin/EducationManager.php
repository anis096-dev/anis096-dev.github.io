<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\EducationType;
use App\Models\Education;
use App\Models\Profile;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Manage Education')]
#[Layout('layouts.admin')]
class EducationManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    #[Validate(['required', 'string', 'max:255'])]
    public string $degree = '';

    #[Validate(['required', 'string', 'max:255'])]
    public string $institution = '';

    #[Validate(['required', 'string', 'max:255'])]
    public string $periodLabel = '';

    #[Validate(['required', 'in:degree,certification'])]
    public string $type = '';

    #[Validate(['nullable', 'string'])]
    public ?string $details = null;

    #[Validate(['required', 'integer', 'min:0'])]
    public int $sortOrder = 0;

    public ?string $successMessage = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Education::class);
        $this->type = EducationType::Degree->value;
    }

    public function create(): void
    {
        $this->authorize('create', Education::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $education = Education::findOrFail($id);
        $this->authorize('update', $education);

        $this->editingId = $education->id;
        $this->degree = $education->degree;
        $this->institution = $education->institution;
        $this->periodLabel = $education->period_label;
        $this->type = $education->type->value;
        $this->details = $education->details;
        $this->sortOrder = $education->sort_order;
        $this->successMessage = null;
        $this->showForm = true;
    }

    public function save(): void
    {
        $education = $this->editingId ? Education::findOrFail($this->editingId) : new Education;
        $this->authorize($this->editingId ? 'update' : 'create', $education);

        $validated = $this->validate();

        $education->fill([
            'profile_id' => Profile::query()->value('id'),
            'degree' => $validated['degree'],
            'institution' => $validated['institution'],
            'period_label' => $validated['periodLabel'],
            'type' => $validated['type'],
            'details' => $validated['details'] ?: null,
            'sort_order' => $validated['sortOrder'],
        ])->save();

        $this->resetForm();
        $this->successMessage = 'Education saved successfully.';
        $this->dispatch('education-saved');
    }

    public function delete(int $id): void
    {
        $education = Education::findOrFail($id);
        $this->authorize('delete', $education);
        $education->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->successMessage = 'Education deleted successfully.';
        $this->dispatch('education-deleted');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['degree', 'institution', 'periodLabel', 'type', 'details', 'sortOrder']);
        $this->type = EducationType::Degree->value;
        $this->editingId = null;
        $this->showForm = false;
        $this->successMessage = null;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.education-manager', [
            'educations' => Education::query()->ordered()->get(),
            'types' => array_map(fn (EducationType $type): array => [
                'value' => $type->value,
                'label' => $type->label(),
            ], EducationType::cases()),
        ]);
    }
}
