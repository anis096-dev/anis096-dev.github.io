<?php

declare(strict_types=1);

return [
    /*
     * With no disk configured the exporter writes to base_path('dist').
     * Crawling is disabled: AppServiceProvider supplies '/' plus every current
     * project slug, so /login, /admin/* and /livewire/update are never exported.
     */
    'crawl' => false,

    'use_streaming' => false,

    'paths' => [
        '', // home page: /
    ],

    'include_files' => [
        'public' => '',
        // Explicitly copy every committed project cover and gallery screenshot.
        'public/images' => 'images',
    ],

    'exclude_file_patterns' => [
        '/.php$/',
        '/mix-manifest\.json$/',
    ],

    'clean_before_export' => true,

    'disk' => null, // null => base_path('dist')

    'before' => [
        // 'assets' => 'npm run build',
    ],

    'after' => [
        //
    ],
];
