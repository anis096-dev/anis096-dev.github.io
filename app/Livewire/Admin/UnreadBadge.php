<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class UnreadBadge extends Component
{
    #[On('message-updated')]
    public function render(): View
    {
        return view('livewire.admin.unread-badge', [
            'count' => ContactMessage::unread()->count(),
        ]);
    }
}
