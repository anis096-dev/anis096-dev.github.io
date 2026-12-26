<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Project;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Projects & Case Studies')]
class ProjectsShowcase extends Component
{
    #[Url]
    public string $category = 'All';

    public string $search = '';

    /**
     * @return array<int, string>
     */
    public function categories(): array
    {
        return array_merge(['All'], Project::categories());
    }

    public function setCategory(string $category): void
    {
        $this->category = in_array($category, $this->categories(), true) ? $category : 'All';
    }

    public function clearFilters(): void
    {
        $this->reset(['search']);
        $this->category = 'All';
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::query()
            ->byCategory($this->category === 'All' ? null : $this->category)
            ->search($this->search)
            ->ordered()
            ->get();
    }

    public function render()
    {
        return view('livewire.projects-showcase');
    }
}
