<?php

declare(strict_types=1);

namespace App\Services;

use App\Livewire\Admin\JobApplicationsManager;
use App\Models\JobApplication;
use App\Models\Profile;
use Barryvdh\DomPDF\Facade\Pdf;

/**
 * Fine-grained CV layout style: defaults, ranges, normalization, quick presets,
 * and the DomPDF page-count measurement shared by the editor and preview.
 *
 * All values live inside generated_cv_data['style'] so no migration is
 * required and older saved CVs (missing keys, or only holding density/accent)
 * keep rendering through the safe defaults below.
 */
class CvStyleService
{
    /** Template -> visual variant + fallback accent/font defaults. */
    public const TEMPLATE_DEFAULTS = [
        'ats-classic' => [
            'accent' => 'classic',
            'font_family' => 'times',
        ],
        'ats-modern' => [
            'accent' => 'teal',
            'font_family' => 'helvetica',
        ],
        'ats-compact' => [
            'accent' => 'classic',
            'font_family' => 'dejavu-sans',
        ],
    ];

    /**
     * DomPDF-safe font registry. Each key maps to the CSS font-family stack
     * used identically in the browser preview and the PDF export.
     *
     * @var array<string, array{label: string, css: string}>
     */
    public const FONT_FAMILIES = [
        'dejavu-sans' => ['label' => 'DejaVu Sans (bundled)', 'css' => "'DejaVu Sans', sans-serif"],
        'helvetica' => ['label' => 'Helvetica / Arial', 'css' => 'Helvetica, Arial, sans-serif'],
        'times' => ['label' => 'Times / Serif', 'css' => "'Times New Roman', Times, serif"],
    ];

    /**
     * Numeric control definition: min, max, step, decimals, label, unit.
     *
     * @var array<string, array{min: float, max: float, step: float, decimals: int, label: string, unit: string, default: float}>
     */
    public const NUMERIC = [
        // Typography (pt)
        'body_font_size' => ['min' => 6.5, 'max' => 13.0, 'step' => 0.1, 'decimals' => 1, 'label' => 'Body font size', 'unit' => 'pt', 'default' => 9.5],
        'name_size' => ['min' => 14.0, 'max' => 30.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Name / header title size', 'unit' => 'pt', 'default' => 18.0],
        'title_size' => ['min' => 8.0, 'max' => 15.0, 'step' => 0.1, 'decimals' => 1, 'label' => 'Role / headline size', 'unit' => 'pt', 'default' => 9.5],
        'section_title_size' => ['min' => 7.5, 'max' => 14.0, 'step' => 0.1, 'decimals' => 1, 'label' => 'Section heading size', 'unit' => 'pt', 'default' => 9.0],
        'line_height' => ['min' => 1.0, 'max' => 1.7, 'step' => 0.02, 'decimals' => 2, 'label' => 'Line height', 'unit' => '×', 'default' => 1.35],
        // Page margins (mm)
        'margin_top' => ['min' => 4.0, 'max' => 25.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Top margin', 'unit' => 'mm', 'default' => 12.0],
        'margin_bottom' => ['min' => 4.0, 'max' => 25.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Bottom margin', 'unit' => 'mm', 'default' => 12.0],
        'margin_left' => ['min' => 4.0, 'max' => 25.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Left margin', 'unit' => 'mm', 'default' => 14.0],
        'margin_right' => ['min' => 4.0, 'max' => 25.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Right margin', 'unit' => 'mm', 'default' => 14.0],
        // Spacing (pt)
        'header_gap' => ['min' => 2.0, 'max' => 24.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Header bottom gap', 'unit' => 'pt', 'default' => 10.5],
        'section_gap' => ['min' => 2.0, 'max' => 24.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Section top/bottom gap', 'unit' => 'pt', 'default' => 10.5],
        'entry_gap' => ['min' => 1.0, 'max' => 18.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Entry / item gap', 'unit' => 'pt', 'default' => 7.5],
        'bullet_gap' => ['min' => 0.0, 'max' => 10.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Bullet item gap', 'unit' => 'pt', 'default' => 1.5],
        'bullet_indent' => ['min' => 8.0, 'max' => 22.0, 'step' => 0.5, 'decimals' => 1, 'label' => 'Bullet list left indent', 'unit' => 'pt', 'default' => 12.0],
    ];

    /**
     * Quick presets are convenience shortcuts only — they fill the numeric
     * inputs; every value remains freely editable afterwards.
     *
     * @var array<string, array{label: string, values: array<string, float|int>}>
     */
    public const PRESETS = [
        'compact' => [
            'label' => 'Compact',
            'values' => [
                'body_font_size' => 9.0,
                'name_size' => 17.0,
                'title_size' => 9.0,
                'section_title_size' => 8.5,
                'line_height' => 1.2,
                'margin_top' => 9.0,
                'margin_bottom' => 9.0,
                'margin_left' => 11.0,
                'margin_right' => 11.0,
                'header_gap' => 6.0,
                'section_gap' => 7.0,
                'entry_gap' => 5.0,
                'bullet_gap' => 1.0,
                'bullet_indent' => 11.0,
            ],
        ],
        'normal' => [
            'label' => 'Normal',
            'values' => [
                'body_font_size' => 9.5,
                'name_size' => 18.0,
                'title_size' => 9.5,
                'section_title_size' => 9.0,
                'line_height' => 1.35,
                'margin_top' => 12.0,
                'margin_bottom' => 12.0,
                'margin_left' => 14.0,
                'margin_right' => 14.0,
                'header_gap' => 10.5,
                'section_gap' => 10.5,
                'entry_gap' => 7.5,
                'bullet_gap' => 1.5,
                'bullet_indent' => 12.0,
            ],
        ],
        'spacious' => [
            'label' => 'Spacious',
            'values' => [
                'body_font_size' => 10.5,
                'name_size' => 20.5,
                'title_size' => 10.5,
                'section_title_size' => 10.0,
                'line_height' => 1.5,
                'margin_top' => 16.0,
                'margin_bottom' => 16.0,
                'margin_left' => 18.0,
                'margin_right' => 18.0,
                'header_gap' => 15.0,
                'section_gap' => 15.0,
                'entry_gap' => 10.5,
                'bullet_gap' => 2.0,
                'bullet_indent' => 14.0,
            ],
        ],
    ];

    /** Readable minimums respected by "Fit to 1 Page". */
    public const FIT_MINIMUMS = [
        'body_font_size' => 7.5,
        'name_size' => 14.0,
        'title_size' => 8.0,
        'section_title_size' => 7.5,
        'line_height' => 1.0,
        'margin_top' => 6.0,
        'margin_bottom' => 6.0,
        'margin_left' => 6.0,
        'margin_right' => 6.0,
        'header_gap' => 2.0,
        'section_gap' => 2.0,
        'entry_gap' => 1.0,
        'bullet_gap' => 0.0,
        'bullet_indent' => 8.0,
    ];

    /**
     * Template-specific starting values (variant character), used for the
     * "Reset to Template Defaults" action and when a numeric key is missing.
     *
     * @return array<string, float|int>
     */
    public function templateValues(string $template): array
    {
        $variant = $this->variantForTemplate($template);

        return match ($variant) {
            'compact' => [
                'body_font_size' => 9.0,
                'name_size' => 16.5,
                'title_size' => 9.0,
                'section_title_size' => 8.5,
                'line_height' => 1.25,
                'margin_top' => 9.0,
                'margin_bottom' => 9.0,
                'margin_left' => 11.0,
                'margin_right' => 11.0,
                'header_gap' => 6.0,
                'section_gap' => 7.0,
                'entry_gap' => 5.0,
                'bullet_gap' => 1.0,
                'bullet_indent' => 10.0,
            ],
            'modern' => [
                'body_font_size' => 9.5,
                'name_size' => 18.5,
                'title_size' => 10.0,
                'section_title_size' => 9.0,
                'line_height' => 1.38,
                'margin_top' => 12.0,
                'margin_bottom' => 12.0,
                'margin_left' => 14.0,
                'margin_right' => 14.0,
                'header_gap' => 10.5,
                'section_gap' => 10.5,
                'entry_gap' => 7.5,
                'bullet_gap' => 1.5,
                'bullet_indent' => 12.0,
            ],
            default => [
                'body_font_size' => 9.5,
                'name_size' => 18.0,
                'title_size' => 9.5,
                'section_title_size' => 9.0,
                'line_height' => 1.35,
                'margin_top' => 12.0,
                'margin_bottom' => 12.0,
                'margin_left' => 14.0,
                'margin_right' => 14.0,
                'header_gap' => 10.5,
                'section_gap' => 10.5,
                'entry_gap' => 7.5,
                'bullet_gap' => 1.5,
                'bullet_indent' => 12.0,
            ],
        };
    }

    /**
     * Complete default style array for a template.
     *
     * @return array<string, mixed>
     */
    public function defaults(string $template = 'ats-classic'): array
    {
        $templateDefaults = self::TEMPLATE_DEFAULTS[$template] ?? self::TEMPLATE_DEFAULTS['ats-classic'];

        $style = [
            'section_projects' => true,
            'section_education' => true,
            'section_certifications' => true,
            'density' => 'normal',
            'accent' => $templateDefaults['accent'],
            'font_family' => $templateDefaults['font_family'],
        ];

        foreach ($this->templateValues($template) as $key => $value) {
            $style[$key] = $value;
        }

        return $style;
    }

    /**
     * Normalize any stored/edited style into a complete, range-safe array.
     *
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    public function normalize(array $style, string $template = 'ats-classic'): array
    {
        $defaults = $this->defaults($template);

        $density = (string) ($style['density'] ?? 'normal');
        if (! array_key_exists($density, self::PRESETS)) {
            $density = 'normal';
        }

        $accent = (string) ($style['accent'] ?? $defaults['accent']);
        if (! array_key_exists($accent, JobApplicationsManager::ACCENTS)) {
            $accent = $defaults['accent'];
        }

        $fontFamily = (string) ($style['font_family'] ?? $defaults['font_family']);
        if (! array_key_exists($fontFamily, self::FONT_FAMILIES)) {
            $fontFamily = $defaults['font_family'];
        }

        $normalized = [
            'section_projects' => filter_var($style['section_projects'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'section_education' => filter_var($style['section_education'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'section_certifications' => filter_var($style['section_certifications'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'density' => $density,
            'accent' => $accent,
            'font_family' => $fontFamily,
        ];

        foreach (self::NUMERIC as $key => $definition) {
            $raw = $style[$key] ?? null;
            $value = is_numeric($raw) ? (float) $raw : (float) $defaults[$key];
            $normalized[$key] = $this->clamp($key, $value);
        }

        return $normalized;
    }

    /**
     * Clamp a numeric value to its allowed range and snap it to its step.
     */
    public function clamp(string $key, float $value): float
    {
        $definition = self::NUMERIC[$key];
        $value = max($definition['min'], min($definition['max'], $value));
        $value = round($value / $definition['step']) * $definition['step'];

        return round(max($definition['min'], min($definition['max'], $value)), $definition['decimals']);
    }

    /**
     * Apply a quick preset over the numeric values while preserving toggles,
     * accent and font family.
     *
     * @param  array<string, mixed>  $style
     * @return array<string, mixed>
     */
    public function applyPreset(array $style, string $preset): array
    {
        if (! array_key_exists($preset, self::PRESETS)) {
            return $style;
        }

        $style['density'] = $preset;
        foreach (self::PRESETS[$preset]['values'] as $key => $value) {
            $style[$key] = $value;
        }

        return $this->normalize($style);
    }

    /**
     * Resolve the template variant ('classic' | 'modern' | 'compact') from a
     * template view/key name.
     */
    public function variantForTemplate(string $template): string
    {
        return match (true) {
            str_contains($template, 'compact') => 'compact',
            str_contains($template, 'modern') => 'modern',
            default => 'classic',
        };
    }

    /**
     * Render the CV template through DomPDF exactly like the PDF download and
     * return the real rendered page count.
     */
    public function domPdfPageCount(JobApplication $application): int
    {
        $pdf = Pdf::loadView($application->templateView(), [
            'application' => $application,
            'profile' => Profile::query()->first(),
            'cv' => $application->cvData(),
        ])->setPaper('a4', 'portrait');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        return (int) $dompdf->getCanvas()->get_page_count();
    }

    /**
     * Iteratively tighten the style (small steps) until DomPDF reports exactly
     * one page, respecting readable minimums. Returns the tightened style and
     * the final measured page count.
     *
     * @param  array<string, mixed>  $style
     * @return array{style: array<string, mixed>, page_count: int, fits: bool}
     */
    public function fitToOnePage(JobApplication $application, array $style): array
    {
        $style = $this->normalize($style, (string) $application->selected_template);
        $this->writeStyle($application, $style);
        $pageCount = $this->domPdfPageCount($application);

        if ($pageCount <= 1) {
            return ['style' => $style, 'page_count' => $pageCount, 'fits' => true];
        }

        // Ordered tightening stages. Each stage shrinks a group of variables in
        // small, readable steps before the next stage kicks in.
        $stages = [
            // 1. Spacing & rhythm first (least visually destructive).
            ['keys' => ['section_gap', 'entry_gap', 'header_gap'], 'step' => 0.5],
            ['keys' => ['bullet_gap'], 'step' => 0.5],
            ['keys' => ['line_height'], 'step' => 0.02],
            // 2. Page margins.
            ['keys' => ['margin_top', 'margin_bottom'], 'step' => 0.5],
            ['keys' => ['margin_left', 'margin_right'], 'step' => 0.5],
            // 3. Type sizes.
            ['keys' => ['section_title_size', 'title_size'], 'step' => 0.1],
            ['keys' => ['body_font_size'], 'step' => 0.1],
            ['keys' => ['name_size'], 'step' => 0.5],
            // 4. Remaining spacing to floor.
            ['keys' => ['header_gap', 'section_gap', 'entry_gap', 'bullet_gap'], 'step' => 0.5],
            // 5. Final line-height squeeze.
            ['keys' => ['line_height'], 'step' => 0.02],
        ];

        foreach ($stages as $stage) {
            while ($pageCount > 1) {
                $changed = false;
                foreach ($stage['keys'] as $key) {
                    $minimum = self::FIT_MINIMUMS[$key];
                    $next = $this->clamp($key, ((float) $style[$key]) - $stage['step']);
                    if ($next < $minimum) {
                        $next = $minimum;
                    }
                    if ($next < (float) $style[$key]) {
                        $style[$key] = $next;
                        $changed = true;
                    }
                }

                if (! $changed) {
                    break;
                }

                $this->writeStyle($application, $style);
                $pageCount = $this->domPdfPageCount($application);
            }

            if ($pageCount <= 1) {
                break;
            }
        }

        return ['style' => $style, 'page_count' => $pageCount, 'fits' => $pageCount <= 1];
    }

    /**
     * Measure a given style against a temporary copy of the application
     * without touching the persisted record.
     *
     * @param  array<string, mixed>  $style
     */
    public function pageCountForStyle(JobApplication $application, array $style): int
    {
        $clone = $application->replicate();
        $clone->id = $application->id;
        $clone->exists = true;
        $this->writeStyle($clone, $this->normalize($style, (string) $application->selected_template));

        return $this->domPdfPageCount($clone);
    }

    /**
     * @param  array<string, mixed>  $style
     */
    private function writeStyle(JobApplication $application, array $style): void
    {
        $existing = is_array($application->generated_cv_data) ? $application->generated_cv_data : [];
        $existing['style'] = $style;
        $application->generated_cv_data = $existing;
    }
}
