<?php

declare(strict_types=1);

use App\Models\Project;
use App\Support\StaticExport;

beforeEach(function () {
    $this->seed();
});

it('keeps livewire islands on the served portfolio', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('wire:snapshot', false)
        ->assertSee('wire:submit="submit"', false);
});

it('renders client-side project filters and an email fallback for static exports', function () {
    $this->withHeader(StaticExport::HEADER, 'true')
        ->get('/')
        ->assertOk()
        ->assertSee('x-model.debounce.300ms="search"', false)
        ->assertSee('get visibleIds()', false)
        ->assertSee('No matching projects')
        ->assertSee('static demo hosted on GitHub Pages')
        ->assertSee('mailto:anis.aw0096@gmail.com?subject=Portfolio%20enquiry', false)
        ->assertSee('eHealth Online Appointment Platform')
        ->assertDontSee('wire:snapshot', false)
        ->assertDontSee('wire:submit="submit"', false);
});

it('exports project detail pages without any livewire island', function () {
    $project = Project::query()->firstOrFail();

    $this->withHeader(StaticExport::HEADER, 'true')
        ->get(route('projects.show', $project))
        ->assertOk()
        ->assertSee($project->title)
        ->assertDontSee('wire:snapshot', false);
});

it('configures the static export for the dist directory', function () {
    expect(config('export.crawl'))->toBeFalse()
        ->and(config('export.paths'))->toContain('')
        ->and(config('export.paths'))->toContain('login')
        ->and(config('export.paths'))->toContain('admin')
        ->and(config('export.include_files'))->toHaveKey('public')
        ->and(config('export.include_files'))->toHaveKey('public/images')
        ->and(config('export.disk'))->toBeNull();
});
