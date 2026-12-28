{{-- ATS Modern: minimalist sans-serif with subtle accent headers and balanced spacing. --}}
@php
    $presets = [
        'classic' => ['accent' => '#1f2937', 'border' => '#cbd5e1'],
        'navy' => ['accent' => '#1e3a8a', 'border' => '#bfdbfe'],
        'teal' => ['accent' => '#0f766e', 'border' => '#99f6e4'],
        'slate' => ['accent' => '#475569', 'border' => '#cbd5e1'],
        'burgundy' => ['accent' => '#7f1d1d', 'border' => '#fecaca'],
    ];
    // Without an explicit accent, keep the original Modern teal look.
    $rawStyle = is_array($application->generated_cv_data ?? null) && is_array($application->generated_cv_data['style'] ?? null)
        ? $application->generated_cv_data['style']
        : (is_array($cv['style'] ?? null) ? $cv['style'] : []);
    $accentKey = (string) ($rawStyle['accent'] ?? 'teal');
    $preset = $presets[$accentKey] ?? $presets['teal'];
@endphp
@include('cv-templates.partials.document', [
    'accent' => $preset['accent'],
    'borderColor' => $preset['border'],
    'font' => "Helvetica, Arial, sans-serif",
    'variant' => 'modern',
    'templateKey' => 'ats-modern',
])
