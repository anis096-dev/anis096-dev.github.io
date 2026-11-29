<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use App\Models\Experience;
use App\Models\Profile;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function mount(): void
    {
        $this->authorize('viewAny', Project::class);
    }

    public function render(): View
    {
        return view('livewire.admin.dashboard', [
            'stats' => [
                'Projects' => Project::count(),
                'Skills' => Skill::count(),
                'Experience entries' => Experience::count(),
                'Unread messages' => ContactMessage::unread()->count(),
            ],
            'profile' => Profile::query()->first(),
            'recentMessages' => ContactMessage::query()->recent()->limit(5)->get(),
            'admin' => User::query()->where('is_admin', true)->first(),
        ]);
    }
}
