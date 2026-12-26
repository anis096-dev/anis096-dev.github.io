<div class="space-y-8">
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($stats as $label => $value)
            <article class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ $label }}</p>
                <p class="mt-3 text-3xl font-semibold tracking-tight text-zinc-900 dark:text-zinc-50">{{ $value }}</p>
            </article>
        @endforeach
    </section>

    <section class="grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">
        <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Recent messages</h2>
                <a href="{{ route('admin.messages') }}" class="rounded text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">View all →</a>
            </div>

            @if ($recentMessages->isEmpty())
                <p class="mt-6 text-sm text-zinc-500">No messages yet.</p>
            @else
                <ul class="mt-5 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($recentMessages as $message)
                        <li class="flex items-start justify-between gap-4 py-3.5">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $message->subject }}</p>
                                <p class="mt-0.5 truncate text-xs text-zinc-500">{{ $message->name }} · {{ $message->created_at?->diffForHumans() }}</p>
                            </div>
                            @unless ($message->is_read)
                                <span class="shrink-0 rounded-full bg-teal-50 px-2 py-0.5 text-xs font-semibold text-teal-700 dark:bg-teal-500/15 dark:text-teal-300">New</span>
                            @endunless
                        </li>
                    @endforeach
                </ul>
            @endif
        </article>

        <article class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <h2 class="text-base font-semibold text-zinc-900 dark:text-zinc-100">Site status</h2>
            <dl class="mt-5 space-y-4 text-sm">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-zinc-400">Profile</dt>
                    <dd class="mt-1 font-medium text-zinc-800 dark:text-zinc-100">{{ $profile?->full_name ?? 'Not configured' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-zinc-400">Headline</dt>
                    <dd class="mt-1 leading-6 text-zinc-600 dark:text-zinc-300">{{ $profile?->headline ?? 'Add profile details' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-zinc-400">Administrator</dt>
                    <dd class="mt-1 font-medium text-zinc-800 dark:text-zinc-100">{{ $admin?->email ?? 'None' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-zinc-400">CV / Resume</dt>
                    <dd class="mt-1">
                        @if ($profile?->resumeUrl())
                            <a href="{{ $profile->resumeUrl() }}" target="_blank" rel="noopener noreferrer" class="font-medium text-teal-700 hover:underline dark:text-teal-300">View CV ↗</a>
                            <a href="{{ $profile->resumeDownloadUrl() }}" class="ml-3 font-medium text-teal-700 hover:underline dark:text-teal-300">Download ↓</a>
                        @else
                            <span class="font-medium text-zinc-500">Not uploaded</span>
                        @endif
                    </dd>
                </div>
            </dl>
            <a href="{{ route('admin.profile') }}" class="mt-6 inline-block rounded-lg border border-zinc-300 px-3.5 py-2 text-sm font-medium text-zinc-700 transition hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">Edit profile</a>
        </article>
    </section>
</div>
