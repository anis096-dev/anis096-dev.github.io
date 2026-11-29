<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Project;
use Illuminate\Support\ServiceProvider;
use Spatie\Export\Exporter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Static exports are intentionally limited to public pages. Resolving the
        // exporter only for `php artisan export` keeps routine bootstraps free of
        // database queries (e.g. on a fresh install before migrations run).
        if (! $this->app->runningInConsole() || ! in_array('export', $_SERVER['argv'] ?? [], true)) {
            return;
        }

        /** @var Exporter $exporter */
        $exporter = $this->app->make(Exporter::class);

        $exporter->crawl(false);
        $exporter->paths([
            '',
            ...Project::query()
                ->pluck('slug')
                ->map(fn (string $slug): string => "projects/{$slug}")
                ->all(),
        ]);
    }
}
