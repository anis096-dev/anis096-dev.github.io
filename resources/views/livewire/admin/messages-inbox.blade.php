<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter messages">
            @foreach (['all' => 'All', 'unread' => 'Unread', 'read' => 'Read'] as $value => $label)
                <button type="button" wire:click="setFilter('{{ $value }}')" aria-pressed="{{ $filter === $value ? 'true' : 'false' }}" @class([
                    'rounded-lg px-3.5 py-2 text-sm font-medium transition',
                    'bg-teal-700 text-white' => $filter === $value,
                    'border border-zinc-200 bg-white text-zinc-600 hover:border-teal-400 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300' => $filter !== $value,
                ])>{{ $label }}</button>
            @endforeach
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search messages…" aria-label="Search messages" class="rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
            <button type="button" wire:click="markAllRead" wire:confirm="Mark all unread messages as read?" class="rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-600 dark:border-zinc-700 dark:text-zinc-300">Mark all read</button>
        </div>
    </div>

    @if ($this->messages()->isEmpty())
        <div class="rounded-2xl border border-dashed border-zinc-300 px-6 py-14 text-center dark:border-zinc-700">
            <p class="text-sm font-medium text-zinc-800 dark:text-zinc-100">No messages found</p>
            <p class="mt-1 text-sm text-zinc-500">New inquiries will appear here.</p>
        </div>
    @else
        <div class="grid gap-4 xl:grid-cols-2">
            @foreach ($this->messages() as $message)
                <article @class([
                    'rounded-2xl border bg-white p-5 shadow-sm dark:bg-zinc-900',
                    'border-teal-300 dark:border-teal-700/60' => ! $message->is_read,
                    'border-zinc-200 dark:border-zinc-800' => $message->is_read,
                ])>
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <h2 class="truncate text-sm font-semibold text-zinc-900 dark:text-zinc-100">{{ $message->subject }}</h2>
                            <p class="mt-1 text-xs text-zinc-500">{{ $message->name }} · <a href="mailto:{{ $message->email }}" class="hover:underline">{{ $message->email }}</a></p>
                        </div>
                        <span class="shrink-0 text-xs text-zinc-400">{{ $message->created_at?->diffForHumans() }}</span>
                    </div>

                    <p class="mt-4 whitespace-pre-line text-sm leading-6 text-zinc-600 dark:text-zinc-300">{{ $message->message }}</p>

                    <div class="mt-5 flex items-center gap-3 border-t border-zinc-100 pt-4 dark:border-zinc-800">
                        @unless ($message->is_read)
                            <button type="button" wire:click="markRead({{ $message->id }})" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Mark read</button>
                        @else
                            <span class="text-xs text-zinc-400">Read</span>
                        @endunless
                        <a href="mailto:{{ $message->email }}?subject=Re: {{ rawurlencode($message->subject) }}" class="text-xs font-semibold text-teal-700 hover:underline dark:text-teal-300">Reply ↗</a>
                        <button type="button" wire:click="delete({{ $message->id }})" wire:confirm="Delete this message?" class="ml-auto text-xs font-medium text-red-600 hover:underline">Delete</button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
