<?php

declare(strict_types=1);

return [
    /*
     * With no disk configured the exporter writes to base_path('dist').
     * Crawling is disabled: AppServiceProvider only adds the current project
     * slugs. /login and /admin are rendered as backend-free Alpine pages by
     * DemoSandboxMiddleware, so no Livewire or PHP endpoints are exported.
     */
    'crawl' => false,

    'use_streaming' => false,

    'paths' => [
        '', // home page: /
        'login', // static recruiter login (dist/login/index.html)
        'admin', // client-side admin sandbox (dist/admin/index.html)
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
