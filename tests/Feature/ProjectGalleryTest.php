<?php

declare(strict_types=1);

use App\Livewire\Admin\ProjectsManager;
use App\Models\Project;
use App\Support\ProjectImageStorage;
use App\Support\StaticExport;
use Illuminate\Http\Testing\File as FakeFile;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(adminUser());
});

afterEach(function () {
    foreach (['pest-cover-project', 'pest-gallery-project', 'pest-lightbox-project'] as $slug) {
        File::deleteDirectory(public_path(ProjectImageStorage::ROOT.'/'.$slug));
    }
});

function validProjectPayload(array $overrides = []): array
{
    return array_merge([
        'title' => 'Pest Gallery Project',
        'slug' => 'pest-cover-project',
        'category' => 'Health IT',
        'shortSummary' => 'A project used to verify cover and gallery image handling.',
        'caseStudyMarkdown' => "## Problem\n\nImages must survive static export.\n\n## Impact\n\nEvery screenshot is visible on GitHub Pages.",
        'techStackInput' => 'Laravel 13, Livewire 4',
        'sortOrder' => 42,
    ], $overrides);
}

it('uploads and replaces a sanitized cover image in the public images directory', function () {
    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->fill(validProjectPayload())
        ->set('thumbnail', FakeFile::image('My Cover.png', 1600, 900))
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::where('slug', 'pest-cover-project')->firstOrFail();
    $originalPath = $project->thumbnail_path;

    expect($originalPath)->toStartWith('images/projects/pest-cover-project/')
        ->and(basename($originalPath))->toMatch('/^pest-cover-project-cover-\d{14}-[a-z0-9]{6}\.png$/')
        ->and($project->thumbnailUrl())->toBe('/'.$originalPath)
        ->and(File::exists(public_path($originalPath)))->toBeTrue();

    Livewire::test(ProjectsManager::class)
        ->call('edit', $project->id)
        ->set('thumbnail', FakeFile::image('replacement.jpeg', 1280, 720))
        ->call('save')
        ->assertHasNoErrors();

    $project->refresh();

    expect($project->thumbnail_path)->not->toBe($originalPath)
        ->and($project->thumbnail_path)->toEndWith('.jpeg')
        ->and(File::exists(public_path($originalPath)))->toBeFalse()
        ->and(File::exists(public_path($project->thumbnail_path)))->toBeTrue();
});

it('uploads multiple gallery screenshots and appends new ones on later saves', function () {
    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->fill(validProjectPayload(['slug' => 'pest-gallery-project', 'title' => 'Pest Gallery Project']))
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::where('slug', 'pest-gallery-project')->firstOrFail();

    Livewire::test(ProjectsManager::class)
        ->call('edit', $project->id)
        ->set('gallery', [
            FakeFile::image('first-screenshot.png', 1600, 900),
            FakeFile::image('second-screenshot.jpg', 1200, 800),
        ])
        ->call('save')
        ->assertHasNoErrors();

    $project->refresh();

    expect($project->gallery_images)->toHaveCount(2)
        ->and($project->galleryImageCount())->toBe(2);

    foreach ($project->galleryUrls() as $url) {
        expect($url)->toStartWith('/images/projects/pest-gallery-project/')
            ->and(File::exists(public_path(ltrim($url, '/'))))->toBeTrue();
    }

    Livewire::test(ProjectsManager::class)
        ->call('edit', $project->id)
        ->set('gallery', [FakeFile::image('third-screenshot.png', 1400, 900)])
        ->call('save')
        ->assertHasNoErrors();

    $project->refresh();

    expect($project->gallery_images)->toHaveCount(3);
});

it('deletes an individual gallery image from disk and from the database', function () {
    Livewire::test(ProjectsManager::class)
        ->call('create')
        ->fill(validProjectPayload(['slug' => 'pest-gallery-project', 'title' => 'Pest Gallery Project']))
        ->set('gallery', [
            FakeFile::image('keep.png', 1600, 900),
            FakeFile::image('remove.png', 1600, 900),
        ])
        ->call('save')
        ->assertHasNoErrors();

    $project = Project::where('slug', 'pest-gallery-project')->firstOrFail();
    $keptPath = $project->gallery_images[0];
    $removedPath = $project->gallery_images[1];

    expect(File::exists(public_path($removedPath)))->toBeTrue();

    Livewire::test(ProjectsManager::class)
        ->call('edit', $project->id)
        ->call('removeGalleryImage', 1);

    $project->refresh();

    expect($project->gallery_images)->toBe([$keptPath])
        ->and(File::exists(public_path($keptPath)))->toBeTrue()
        ->and(File::exists(public_path($removedPath)))->toBeFalse();
});

it('rejects non image gallery uploads and undersized images', function () {
    $component = Livewire::test(ProjectsManager::class)
        ->call('create')
        ->fill(validProjectPayload(['slug' => 'pest-gallery-project', 'title' => 'Pest Gallery Project']))
        ->set('gallery', [FakeFile::create('payload.txt', 1, 'text/plain')])
        ->call('save');

    expect($component->errors()->has('gallery') || $component->errors()->has('gallery.0'))->toBeTrue()
        ->and(Project::where('slug', 'pest-gallery-project')->exists())->toBeFalse();

    $component = Livewire::test(ProjectsManager::class)
        ->call('create')
        ->fill(validProjectPayload(['slug' => 'pest-gallery-project', 'title' => 'Pest Gallery Project']))
        ->set('gallery', [FakeFile::image('tiny.png', 100, 100)])
        ->call('save');

    expect($component->errors()->has('gallery.0'))->toBeTrue()
        ->and(Project::where('slug', 'pest-gallery-project')->exists())->toBeFalse();
});

it('renders a client-side lightbox with navigation and keyboard support on the case study page', function () {
    $project = Project::factory()->create([
        'title' => 'Pest Lightbox Project',
        'slug' => 'pest-lightbox-project',
        'thumbnail_path' => ProjectImageStorage::store(FakeFile::image('cover.png', 1600, 900), 'pest-lightbox-project', 'cover'),
        'gallery_images' => [
            ProjectImageStorage::store(FakeFile::image('one.png', 1600, 900), 'pest-lightbox-project', 'slide'),
            ProjectImageStorage::store(FakeFile::image('two.png', 1600, 900), 'pest-lightbox-project', 'slide'),
            ProjectImageStorage::store(FakeFile::image('three.png', 1600, 900), 'pest-lightbox-project', 'slide'),
        ],
    ]);

    $response = $this->get(route('projects.show', $project))
        ->assertOk()
        ->assertSee('src="'.$project->thumbnailUrl().'"', false)
        ->assertSee('Screenshot gallery')
        ->assertSee('openAt(0)', false)
        ->assertSee('handleKeydown($event)', false)
        ->assertSee('Escape', false)
        ->assertSee('ArrowRight', false)
        ->assertSee('ArrowLeft', false)
        ->assertSee('Previous', false)
        ->assertSee('x-text="`${index + 1} / ${images.length}`"', false);

    expect(substr_count($response->getContent(), 'aria-label="Open screenshot'))->toBe(3);

    $this->withHeader(StaticExport::HEADER, 'true')
        ->get(route('projects.show', $project))
        ->assertOk()
        ->assertSee('handleKeydown($event)', false)
        ->assertDontSee('wire:snapshot', false);
});

it('bootstraps alpine for static exports without duplicating livewire alpine', function () {
    $javascript = File::get(resource_path('js/app.js'));

    expect($javascript)->toContain("import Alpine from 'alpinejs'")
        ->toContain('window.Alpine')
        ->toContain('Alpine.start()');
});

it('shows cover images and screenshot count badges on homepage cards', function () {
    $this->seed();

    $this->get('/')
        ->assertOk()
        ->assertSee('/images/projects/ehealth-online-appointment-platform/cover.svg', false)
        ->assertSee('2 Screenshots');

    $this->withHeader(StaticExport::HEADER, 'true')
        ->get('/')
        ->assertOk()
        ->assertSee('/images/projects/full-stack-e-commerce-platform/cover.svg', false)
        ->assertSee('2 Screenshots')
        ->assertDontSee('wire:snapshot', false);
});
