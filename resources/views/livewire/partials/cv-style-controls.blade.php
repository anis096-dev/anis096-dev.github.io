{{--
    Fine-grained CV layout controls (Customize CV tab).
    Every numeric value has a range slider + direct numeric input bound to
    style.<key> via wire:model.number.blur. Quick presets are convenience
    shortcuts that merely fill those inputs.
--}}
@php
    $groups = [
        'Typography' => [
            'description' => 'Font sizes are in points (pt); DomPDF and browser use the same physical values.',
            'keys' => ['body_font_size', 'name_size', 'title_size', 'section_title_size', 'line_height'],
        ],
        'Page margins (A4 portrait, mm)' => [
            'description' => 'Page margins are applied via @page so the PDF export and preview share the exact same geometry.',
            'keys' => ['margin_top', 'margin_bottom', 'margin_left', 'margin_right'],
        ],
        'Spacing' => [
            'description' => 'Vertical rhythm between header, sections, entries and bullets (pt).',
            'keys' => ['header_gap', 'section_gap', 'entry_gap', 'bullet_gap', 'bullet_indent'],
        ],
    ];
@endphp

<div class="rounded-lg border border-zinc-200 bg-white p-3 dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h4 class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Layout options</h4>
        <button type="button" wire:click="resetStyleToTemplateDefaults"
                class="rounded-lg border border-zinc-300 px-2.5 py-1 text-xs font-semibold text-zinc-700 hover:border-teal-500 hover:text-teal-700 dark:border-zinc-700 dark:text-zinc-200">
            Reset to Template Defaults
        </button>
    </div>

    {{-- Quick presets (convenience shortcuts that fill the numeric inputs) --}}
    <div class="mt-3">
        <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Quick presets <span class="font-normal text-zinc-400">(fill the inputs, then fine-tune)</span></p>
        <div class="mt-1.5 inline-flex rounded-lg border border-zinc-200 bg-zinc-100 p-0.5 text-xs dark:border-zinc-700 dark:bg-zinc-950">
            @foreach ($presets as $presetKey => $preset)
                <button type="button" wire:click="applyStylePreset('{{ $presetKey }}')"
                        @class([
                            'rounded-md px-3 py-1.5 font-semibold transition',
                            'bg-white text-teal-700 shadow-sm dark:bg-zinc-800 dark:text-teal-300' => ($style['density'] ?? 'normal') === $presetKey,
                            'text-zinc-600 hover:text-zinc-900 dark:text-zinc-300' => ($style['density'] ?? 'normal') !== $presetKey,
                        ])>
                    {{ $preset['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Sections --}}
    <div class="mt-4">
        <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Sections</p>
        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-2">
            @foreach ($sectionToggles as $key => $label)
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm">
                    <input type="checkbox" wire:model.live="style.section_{{ $key }}" class="h-4 w-4 accent-teal-600">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <p class="mt-1 text-[11px] text-zinc-500">Hide optional sections to fit the CV onto one page.</p>
    </div>

    {{-- Font family --}}
    <div class="mt-4">
        <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Font family</p>
        <div class="mt-1.5 flex flex-wrap gap-2">
            @foreach ($fontFamilies as $fontKey => $font)
                <button type="button" wire:click="setStyleFontFamily('{{ $fontKey }}')"
                        @class([
                            'rounded-lg border px-2.5 py-1.5 text-xs font-medium transition',
                            'border-teal-600 bg-teal-50 text-teal-800 ring-1 ring-teal-600 dark:bg-teal-500/10 dark:text-teal-200' => ($style['font_family'] ?? 'times') === $fontKey,
                            'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' => ($style['font_family'] ?? 'times') !== $fontKey,
                        ])>
                    {{ $font['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Accent color --}}
    <div class="mt-4">
        <p class="text-xs font-medium text-zinc-600 dark:text-zinc-300">Accent color</p>
        <div class="mt-1.5 flex flex-wrap gap-2">
            @foreach ($accents as $key => $accent)
                <button type="button" wire:click="setStyleAccent('{{ $key }}')"
                        title="{{ $accent['label'] }}" aria-label="Accent color {{ $accent['label'] }}"
                        @class([
                            'flex items-center gap-2 rounded-lg border px-2.5 py-1.5 text-xs font-medium transition',
                            'border-teal-600 ring-1 ring-teal-600' => ($style['accent'] ?? 'classic') === $key,
                            'border-zinc-200 hover:border-zinc-400 dark:border-zinc-700' => ($style['accent'] ?? 'classic') !== $key,
                        ])>
                    <span class="inline-block h-3.5 w-3.5 rounded-full" style="background-color: {{ $accent['accent'] }}"></span>
                    <span>{{ $accent['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Fine-grained numeric groups --}}
    @foreach ($groups as $groupTitle => $group)
        <div class="mt-5 border-t border-zinc-100 pt-4 dark:border-zinc-800">
            <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-200">{{ $groupTitle }}</p>
            <p class="mt-0.5 text-[11px] text-zinc-500">{{ $group['description'] }}</p>

            <div class="mt-2 space-y-3">
                @foreach ($group['keys'] as $key)
                    @php
                        $control = $numericControls[$key];
                        $value = $style[$key] ?? $control['default'];
                        $inputId = 'cv-style-'.$key;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label for="{{ $inputId }}" class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                                {{ $control['label'] }}
                            </label>
                            <div class="flex items-center gap-1">
                                <input id="{{ $inputId }}" type="number"
                                       wire:model.blur="style.{{ $key }}"
                                       min="{{ $control['min'] }}" max="{{ $control['max'] }}" step="{{ $control['step'] }}"
                                       aria-label="{{ $control['label'] }} ({{ $control['unit'] }})"
                                       class="w-20 rounded-md border border-zinc-300 bg-white px-2 py-1 text-right text-xs font-semibold tabular-nums dark:border-zinc-700 dark:bg-zinc-950">
                                <span class="w-6 text-[11px] text-zinc-400">{{ $control['unit'] }}</span>
                            </div>
                        </div>
                        <input type="range"
                               wire:model.live="style.{{ $key }}"
                               min="{{ $control['min'] }}" max="{{ $control['max'] }}" step="{{ $control['step'] }}"
                               aria-label="{{ $control['label'] }} slider"
                               class="mt-1.5 h-1.5 w-full cursor-pointer accent-teal-600">
                        <div class="mt-0.5 flex justify-between text-[10px] tabular-nums text-zinc-400">
                            <span>{{ $control['min'] }}{{ $control['unit'] }}</span>
                            <span>{{ $control['max'] }}{{ $control['unit'] }}</span>
                        </div>
                        @error('style.'.$key)
                            <p class="mt-1 text-[11px] text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
