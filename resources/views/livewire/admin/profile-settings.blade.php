<div>
    <form wire:submit="save" class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        @if ($saved)
            <div class="mb-6 rounded-lg bg-teal-50 px-4 py-3 text-sm text-teal-800 dark:bg-teal-500/10 dark:text-teal-200" role="status">Profile saved successfully.</div>
        @endif

        <div class="grid gap-5 md:grid-cols-2">
            <div>
                <label for="pr-name" class="block text-sm font-medium">Full name</label>
                <input id="pr-name" type="text" wire:model="fullName" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('fullName') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-headline" class="block text-sm font-medium">Headline</label>
                <input id="pr-headline" type="text" wire:model="headline" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('headline') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="pr-bio" class="block text-sm font-medium">Bio</label>
                <textarea id="pr-bio" rows="4" wire:model="bio" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950"></textarea>
                @error('bio') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-location" class="block text-sm font-medium">Location</label>
                <input id="pr-location" type="text" wire:model="location" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('location') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-email" class="block text-sm font-medium">Email</label>
                <input id="pr-email" type="email" wire:model="email" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-phone" class="block text-sm font-medium">Phone</label>
                <input id="pr-phone" type="text" wire:model="phone" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
            </div>
            <div>
                <label for="pr-status" class="block text-sm font-medium">Availability</label>
                <select id="pr-status" wire:model="availabilityStatus" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                    @foreach ($statuses as $status)
                        <option value="{{ $status['value'] }}">{{ $status['label'] }}</option>
                    @endforeach
                </select>
                @error('availabilityStatus') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-github" class="block text-sm font-medium">GitHub URL</label>
                <input id="pr-github" type="url" wire:model="githubUrl" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('githubUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pr-linkedin" class="block text-sm font-medium">LinkedIn URL</label>
                <input id="pr-linkedin" type="url" wire:model="linkedinUrl" class="mt-1.5 w-full rounded-lg border border-zinc-300 bg-white px-3 py-2 text-sm dark:border-zinc-700 dark:bg-zinc-950">
                @error('linkedinUrl') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="md:col-span-2">
                <label for="pr-resume" class="block text-sm font-medium">Resume PDF <span class="font-normal text-zinc-400">(max 5 MB)</span></label>
                <input id="pr-resume" type="file" wire:model="resume" accept="application/pdf" class="mt-1.5 w-full text-sm">
                @error('resume') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                @if ($profile?->resumeUrl())
                    <a href="{{ $profile->resumeUrl() }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-block text-sm font-medium text-teal-700 hover:underline dark:text-teal-300">Current resume</a>
                    <a href="{{ $profile->resumeDownloadUrl() }}" class="mt-2 ml-3 inline-block text-sm font-medium text-teal-700 hover:underline dark:text-teal-300">Download</a>
                @endif
            </div>
        </div>

        <div class="mt-7">
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 disabled:opacity-70">Save profile</button>
        </div>
    </form>
</div>
