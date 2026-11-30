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
        // Static export paths are added only for `php artisan export`, keeping
        // routine bootstraps free of database queries on a fresh install before
        // migrations run. The home, /login and /admin paths come from config.
        if (! $this->app->runningInConsole() || ! in_array('export', $_SERVER['argv'] ?? [], true)) {
            return;
        }

        /** @var Exporter $exporter */
        $exporter = $this->app->make(Exporter::class);

        $exporter->crawl(false);
        $exporter->paths(
            Project::query()
                ->pluck('slug')
                ->map(fn (string $slug): string => "projects/{$slug}")
                ->all(),
        );
    }
}
