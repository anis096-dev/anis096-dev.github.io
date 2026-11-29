<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Contact Messages')]
#[Layout('layouts.admin')]
class MessagesInbox extends Component
{
    public string $search = '';

    public string $filter = 'all';

    public function mount(): void
    {
        $this->authorize('viewAny', ContactMessage::class);
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'unread', 'read'], true) ? $filter : 'all';
    }

    public function markRead(int $id): void
    {
        $message = ContactMessage::findOrFail($id);
        $this->authorize('update', $message);
        $message->markAsRead();
        $this->dispatch('message-updated');
    }

    public function markAllRead(): void
    {
        $messages = ContactMessage::query()->unread()->get();

        foreach ($messages as $message) {
            $this->authorize('update', $message);
            $message->markAsRead();
        }

        $this->dispatch('message-updated');
    }

    public function delete(int $id): void
    {
        $message = ContactMessage::findOrFail($id);
        $this->authorize('delete', $message);
        $message->delete();
        $this->dispatch('message-updated');
    }

    /**
     * @return Collection<int, ContactMessage>
     */
    #[Computed]
    public function messages(): Collection
    {
        return ContactMessage::query()
            ->when($this->filter === 'unread', fn ($query) => $query->unread())
            ->when($this->filter === 'read', fn ($query) => $query->where('is_read', true))
            ->when($this->search !== '', function ($query): void {
                $needle = '%'.mb_strtolower($this->search).'%';
                $query->where(function ($query) use ($needle): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(email) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(subject) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(message) LIKE ?', [$needle]);
                });
            })
            ->latest()
            ->get();
    }

    public function render(): View
    {
        return view('livewire.admin.messages-inbox');
    }
}
