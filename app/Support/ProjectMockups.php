<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\File;

/**
 * Generates the committed SVG preview banners used when a seeded project has
 * no custom uploaded imagery. SVGs are resolution independent and render
 * identically in Laravel and in the exported GitHub Pages site.
 */
final class ProjectMockups
{
    public const FILES = ['cover.svg', 'architecture.svg', 'dashboard.svg'];

    /**
     * @return array<int, string> Relative paths, cover first.
     */
    public static function ensureGenerated(string $slug): array
    {
        $config = self::config($slug);

        if ($config === null) {
            return [];
        }

        $paths = [];

        foreach (self::FILES as $file) {
            $relative = ProjectImageStorage::ROOT.'/'.$slug.'/'.$file;
            $absolute = public_path($relative);

            if (! File::exists($absolute)) {
                File::ensureDirectoryExists(dirname($absolute), 0755);
                File::put($absolute, self::render($config, $file));
            }

            $paths[] = $relative;
        }

        return $paths;
    }

    public static function isGeneratedPath(?string $path): bool
    {
        if ($path === null) {
            return false;
        }

        foreach (self::FILES as $file) {
            if (str_ends_with($path, '/'.$file)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>|null
     */
    private static function config(string $slug): ?array
    {
        return match ($slug) {
            'ehealth-online-appointment-platform' => [
                'eyebrow' => 'eHEALTH · ONLINE APPOINTMENTS',
                'title' => 'Care that flows, without the friction.',
                'subtitle' => 'Booking, teleconsultation and reminders in one secure workspace.',
                'url' => 'clinic.example/appointments',
                'accent' => '#0d9488',
                'accent_soft' => '#99f6e4',
                'dark' => '#0f766e',
                'metrics' => [['99.9%', 'Platform uptime'], ['40%', 'Less admin time'], ['45%', 'Faster response']],
                'nav' => ['Overview', 'Calendar', 'Patients', 'Messages'],
                'flow' => ['Patient app', 'Booking API', 'Appointment service', 'MySQL + queues', 'SMS & email'],
                'layers' => ['Livewire 4', 'Policy-based RBAC', 'Indexed slots', 'Queued jobs', 'Twilio + mail'],
                'highlights' => ['Encrypted patient fields', 'Composite calendar indexes', '80%+ Pest coverage'],
                'dashboard_title' => 'Appointments today',
                'dashboard_subtitle' => 'Live practitioner availability across clinics',
                'bars' => [120, 170, 140, 210, 180, 240, 200, 160],
                'rows' => ['09:00 · Check-in complete', '10:30 · Video consult', '11:15 · Reminder sent', '14:00 · Follow-up booked'],
                'caption' => 'One source of truth for every practitioner and patient.',
            ],
            'full-stack-e-commerce-platform' => [
                'eyebrow' => 'COMMERCE · CONVERSION FIRST',
                'title' => 'A storefront built to convert.',
                'subtitle' => 'Reactive catalog, resilient checkout and a clear operations dashboard.',
                'url' => 'shop.example/orders',
                'accent' => '#4f46e5',
                'accent_soft' => '#c7d2fe',
                'dark' => '#4338ca',
                'metrics' => [['40%', 'Faster discovery'], ['99.9%', 'Checkout uptime'], ['80%+', 'Test coverage']],
                'nav' => ['Catalog', 'Orders', 'Discounts', 'Inventory'],
                'flow' => ['Storefront', 'Livewire cart', 'Stripe checkout', 'Orders + stock', 'Confirmation mail'],
                'layers' => ['Debounced filters', 'Idempotent totals', 'Webhook signatures', 'Row-level locks', 'Queued notifications'],
                'highlights' => ['Unique SKU indexes', 'Discount rule engine', 'Pest webhook tests'],
                'dashboard_title' => 'Revenue this week',
                'dashboard_subtitle' => 'Orders captured after signature-verified checkout',
                'bars' => [140, 190, 160, 230, 210, 260, 240, 280],
                'rows' => ['#1042 · Paid', '#1041 · Refunded', '#1040 · Paid', '#1039 · Paid'],
                'caption' => 'Checkout stays fast even under peak campaign traffic.',
            ],
            'developer-portfolio-dynamic-cms' => [
                'eyebrow' => 'PORTFOLIO · DYNAMIC CMS',
                'title' => 'Content in. Static out.',
                'subtitle' => 'An admin CMS that publishes a fast GitHub Pages portfolio.',
                'url' => 'admin.example/projects',
                'accent' => '#0f766e',
                'accent_soft' => '#99f6e4',
                'dark' => '#115e59',
                'metrics' => [['3', 'Case studies'], ['0', 'Deploy downtime'], ['100%', 'Client gallery']],
                'nav' => ['Projects', 'Skills', 'Experience', 'Inbox'],
                'flow' => ['Admin CMS', 'SQLite / MySQL', 'Blade pages', 'Static export', 'GitHub Pages'],
                'layers' => ['Policies + auth', 'JSON columns', 'SEO metadata', 'Spatie exporter', 'Alpine lightbox'],
                'highlights' => ['Git-tracked images', 'Zero server roundtrips', 'Pint + Pest in CI'],
                'dashboard_title' => 'Publishing pipeline',
                'dashboard_subtitle' => 'Every edit ships as a pre-rendered static page',
                'bars' => [100, 160, 130, 200, 180, 230, 220, 250],
                'rows' => ['cover.svg · Uploaded', 'architecture.svg · Live', 'dashboard.svg · Live', 'case study · Exported'],
                'caption' => 'One Laravel codebase, two delivery modes: CMS and static site.',
            ],
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function render(array $config, string $file): string
    {
        $accent = self::e((string) $config['accent']);
        $soft = self::e((string) $config['accent_soft']);
        $dark = self::e((string) $config['dark']);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 900" width="1600" height="900" role="img" aria-label="'.self::e((string) $config['title']).'">';
        $svg .= '<defs>'
            .'<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f0fdfa"/><stop offset="0.55" stop-color="#f8fafc"/><stop offset="1" stop-color="#e2e8f0"/></linearGradient>'
            .'<linearGradient id="accent" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="'.$accent.'"/><stop offset="1" stop-color="'.$soft.'"/></linearGradient>'
            .'<filter id="shadow" x="-10%" y="-10%" width="120%" height="130%"><feDropShadow dx="0" dy="18" stdDeviation="24" flood-color="#0f172a" flood-opacity="0.12"/></filter>'
            .'</defs>';
        $svg .= '<rect width="1600" height="900" fill="url(#bg)"/>';
        $svg .= '<circle cx="1480" cy="90" r="230" fill="'.$accent.'" opacity="0.06"/>';
        $svg .= '<circle cx="90" cy="850" r="190" fill="'.$accent.'" opacity="0.06"/>';
        $svg .= self::text(88, 112, (string) $config['eyebrow'], 20, $dark, 700, 'letter-spacing="3"');
        $svg .= self::text(88, 190, (string) $config['title'], 52, '#0f172a', 700);
        $svg .= self::text(88, 238, (string) $config['subtitle'], 24, '#475569');
        $svg .= self::rect(88, 290, 1424, 530, '#ffffff', '#e2e8f0', 28, 'filter="url(#shadow)"');
        $svg .= '<line x1="88" y1="348" x2="1512" y2="348" stroke="#e2e8f0" stroke-width="2"/>';
        $svg .= '<circle cx="122" cy="319" r="7" fill="#fda4af"/><circle cx="150" cy="319" r="7" fill="#fcd34d"/><circle cx="178" cy="319" r="7" fill="#6ee7b7"/>';
        $svg .= self::text(210, 326, (string) $config['url'], 16, '#94a3b8', 500);

        $svg .= match ($file) {
            'architecture.svg' => self::renderArchitecture($config, $accent, $dark),
            'dashboard.svg' => self::renderDashboard($config, $accent, $soft),
            default => self::renderCover($config, $accent, $soft, $dark),
        };

        return $svg.'</svg>';
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function renderCover(array $config, string $accent, string $soft, string $dark): string
    {
        $svg = self::rect(88, 348, 230, 472, '#f8fafc', '#e2e8f0', 0);
        $svg .= self::text(120, 400, (string) $config['nav'][0], 18, $dark, 700);
        $svg .= self::rect(112, 420, 180, 6, 'url(#accent)', 'none', 3);

        foreach (array_slice($config['nav'], 1) as $index => $label) {
            $y = 470 + ($index * 58);
            $svg .= self::rect(112, $y - 26, 180, 42, $index === 1 ? $soft : '#ffffff', $index === 1 ? $accent : '#e2e8f0', 10);
            $svg .= self::text(132, $y, (string) $label, 17, $index === 1 ? $dark : '#64748b', 600);
        }

        foreach ($config['metrics'] as $index => [$value, $label]) {
            $x = 360 + ($index * 370);
            $svg .= self::rect($x, 380, 340, 120, '#f8fafc', '#e2e8f0', 16);
            $svg .= self::text($x + 24, 435, (string) $value, 38, $dark, 700);
            $svg .= self::text($x + 24, 470, (string) $label, 16, '#64748b');
            $svg .= self::rect($x + 270, 410, 46, 8, 'url(#accent)', 'none', 4);
        }

        $svg .= self::rect(360, 530, 770, 260, '#ffffff', '#e2e8f0', 18);
        $svg .= self::text(388, 572, 'Weekly activity', 20, '#0f172a', 600);

        foreach ([620, 680, 740] as $y) {
            $svg .= '<line x1="388" y1="'.$y.'" x2="1100" y2="'.$y.'" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="5 7"/>';
        }

        $svg .= '<path d="M388 742 L488 690 L588 706 L688 636 L788 660 L888 596 L988 620 L1100 560" fill="none" stroke="'.$accent.'" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>';
        $svg .= '<path d="M388 742 L488 690 L588 706 L688 636 L788 660 L888 596 L988 620 L1100 560 L1100 760 L388 760 Z" fill="url(#accent)" opacity="0.15"/>';

        $svg .= self::rect(1160, 530, 324, 260, '#f8fafc', '#e2e8f0', 18);
        $svg .= self::text(1188, 572, 'Latest activity', 20, '#0f172a', 600);

        foreach ($config['rows'] as $index => $row) {
            $y = 612 + ($index * 44);
            $svg .= '<circle cx="1196" cy="'.($y - 6).'" r="5" fill="'.$accent.'"/>';
            $svg .= self::text(1212, $y, (string) $row, 15, '#475569');
        }

        return $svg;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function renderArchitecture(array $config, string $accent, string $dark): string
    {
        $svg = self::text(130, 400, 'Request lifecycle', 22, '#0f172a', 600);

        foreach ($config['flow'] as $index => $label) {
            $x = 130 + ($index * 270);
            $svg .= self::rect($x, 440, 240, 170, '#ffffff', '#e2e8f0', 18);
            $svg .= '<circle cx="'.($x + 34).'" cy="478" r="16" fill="'.$accent.'"/>';
            $svg .= self::text($x + 28, 484, (string) ($index + 1), 16, '#ffffff', 700);
            $svg .= self::text($x + 22, 540, (string) $label, 19, '#0f172a', 650);
            $svg .= self::text($x + 22, 574, (string) $config['layers'][$index], 14, '#64748b');

            if ($index < 4) {
                $arrowX = $x + 252;
                $svg .= '<line x1="'.$arrowX.'" y1="525" x2="'.($arrowX + 12).'" y2="525" stroke="'.$accent.'" stroke-width="3"/>';
                $svg .= '<path d="M'.($arrowX + 12).' 519 L'.($arrowX + 20).' 525 L'.($arrowX + 12).' 531 Z" fill="'.$accent.'"/>';
            }
        }

        foreach ($config['highlights'] as $index => $highlight) {
            $x = 130 + ($index * 450);
            $svg .= self::rect($x, 680, 410, 100, '#f8fafc', '#e2e8f0', 16);
            $svg .= self::rect($x + 22, 706, 8, 48, $accent, 'none', 4);
            $svg .= self::text($x + 46, 735, (string) $highlight, 18, $dark, 600);
        }

        return $svg;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function renderDashboard(array $config, string $accent, string $soft): string
    {
        $svg = self::rect(130, 380, 880, 420, '#ffffff', '#e2e8f0', 18);
        $svg .= self::text(166, 430, (string) $config['dashboard_title'], 24, '#0f172a', 650);
        $svg .= self::text(166, 462, (string) $config['dashboard_subtitle'], 15, '#64748b');

        foreach ($config['bars'] as $index => $height) {
            $x = 180 + ($index * 100);
            $y = 740 - $height;
            $svg .= self::rect($x, $y, 62, $height, $index % 2 === 0 ? $accent : $soft, 'none', 10);
            $svg .= self::text($x + 18, 770, 'W'.($index + 1), 14, '#94a3b8', 600);
        }

        $svg .= '<line x1="166" y1="740" x2="974" y2="740" stroke="#e2e8f0" stroke-width="2"/>';

        $svg .= self::rect(1040, 380, 444, 420, '#f8fafc', '#e2e8f0', 18);
        $svg .= self::text(1074, 430, 'Live feed', 24, '#0f172a', 650);

        foreach ($config['rows'] as $index => $row) {
            $y = 490 + ($index * 66);
            $svg .= self::rect(1074, $y - 30, 376, 52, '#ffffff', '#e2e8f0', 12);
            $svg .= self::text(1092, $y + 3, (string) $row, 16, '#334155', 500);
            $svg .= self::rect(1374, $y - 15, 58, 22, $soft, 'none', 11);
            $svg .= self::text(1385, $y, 'Live', 13, $accent, 700);
        }

        $svg .= self::text(130, 852, (string) $config['caption'], 18, '#64748b');

        return $svg;
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function text(float $x, float $y, string $value, int $size = 18, string $fill = '#0f172a', int $weight = 400, string $extra = ''): string
    {
        return '<text x="'.$x.'" y="'.$y.'" font-family="Inter, Segoe UI, Arial, sans-serif" font-size="'.$size.'" font-weight="'.$weight.'" fill="'.$fill.'" '.$extra.'>'.self::e($value).'</text>';
    }

    private static function rect(float $x, float $y, float $width, float $height, string $fill, string $stroke = 'none', float $radius = 0, string $extra = ''): string
    {
        return '<rect x="'.$x.'" y="'.$y.'" width="'.$width.'" height="'.$height.'" rx="'.$radius.'" fill="'.$fill.'" stroke="'.$stroke.'" '.$extra.'/>';
    }
}
