<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\SkillCategory;
use App\Models\Profile;
use App\Models\Skill;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Manage Skills')]
#[Layout('layouts.admin')]
class SkillsManager extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $category = '';

    public string $proficiency = '';

    public int $sortOrder = 0;

    public function mount(): void
    {
        $this->authorize('viewAny', Skill::class);
        $this->category = SkillCategory::cases()[0]->value;
    }

    public function create(): void
    {
        $this->authorize('create', Skill::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $skill = Skill::findOrFail($id);
        $this->authorize('update', $skill);

        $this->editingId = $skill->id;
        $this->name = $skill->name;
        $this->category = $skill->category->value;
        $this->proficiency = $skill->proficiency ?? '';
        $this->sortOrder = $skill->sort_order;
        $this->showForm = true;
    }

    public function save(): void
    {
        $skill = $this->editingId ? Skill::findOrFail($this->editingId) : new Skill;
        $this->authorize($this->editingId ? 'update' : 'create', $skill);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:'.implode(',', array_map(fn (SkillCategory $category): string => $category->value, SkillCategory::cases()))],
            'proficiency' => ['nullable', 'string', 'max:255'],
            'sortOrder' => ['required', 'integer', 'min:0'],
        ]);

        $skill->fill([
            'profile_id' => Profile::query()->value('id'),
            'name' => $validated['name'],
            'category' => $validated['category'],
            'proficiency' => $validated['proficiency'] ?: null,
            'sort_order' => $validated['sortOrder'],
        ])->save();

        $this->resetForm();
        $this->dispatch('skill-saved');
    }

    public function delete(int $id): void
    {
        $skill = Skill::findOrFail($id);
        $this->authorize('delete', $skill);
        $skill->delete();

        if ($this->editingId === $id) {
            $this->resetForm();
        }

        $this->dispatch('skill-deleted');
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['name', 'proficiency', 'sortOrder']);
        $this->category = SkillCategory::cases()[0]->value;
        $this->editingId = null;
        $this->showForm = false;
        $this->resetValidation();
    }

    public function render(): View
    {
        return view('livewire.admin.skills-manager', [
            'skills' => Skill::query()->orderBy('sort_order')->get()->groupBy(fn (Skill $skill): string => $skill->category->value),
            'categories' => array_map(fn (SkillCategory $category): string => $category->value, SkillCategory::cases()),
        ]);
    }
}
