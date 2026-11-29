<div class="rounded-3xl border border-zinc-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-8">
    @if ($sent)
        <div class="flex min-h-64 flex-col items-center justify-center text-center" role="status">
            <span class="grid h-12 w-12 place-items-center rounded-full bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-300" aria-hidden="true">✓</span>
            <h3 class="mt-5 text-lg font-semibold text-zinc-900 dark:text-zinc-50">Message sent</h3>
            <p class="mt-2 max-w-sm text-sm leading-6 text-zinc-600 dark:text-zinc-300">Thanks for reaching out. I'll get back to you as soon as I can.</p>
            <button type="button" wire:click="$set('sent', false)" class="mt-5 rounded-lg text-sm font-semibold text-teal-700 hover:underline dark:text-teal-300">Send another message</button>
        </div>
    @else
        <form wire:submit="submit" novalidate>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="contact-name" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Your name</label>
                    <input id="contact-name" type="text" wire:model="name" autocomplete="name" class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="Jane Doe">
                    @error('name') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="contact-email" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Email address</label>
                    <input id="contact-email" type="email" wire:model="email" autocomplete="email" class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="jane@example.com">
                    @error('email') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5">
                <label for="contact-subject" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Subject</label>
                <input id="contact-subject" type="text" wire:model="subject" class="mt-2 w-full rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="Project inquiry">
                @error('subject') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="mt-5">
                <label for="contact-message" class="block text-sm font-medium text-zinc-800 dark:text-zinc-200">Message</label>
                <textarea id="contact-message" rows="5" wire:model="message" class="mt-2 w-full resize-y rounded-lg border border-zinc-300 bg-white px-3.5 py-2.5 text-sm transition focus:border-teal-500 focus:ring-2 focus:ring-teal-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" placeholder="Tell me about your project, timeline and goals…"></textarea>
                @error('message') <p class="mt-1.5 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
            </div>

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="contact-website">Website</label>
                <input id="contact-website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <p class="text-xs text-zinc-500 dark:text-zinc-400">Your details stay private and are never shared.</p>
                <button type="submit"
                        wire:loading.attr="disabled"
                        class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 disabled:cursor-wait disabled:opacity-70">
                    <span wire:loading.remove>Send Message</span>
                    <span wire:loading>Sending…</span>
                </button>
            </div>
        </form>
    @endif
</div>
