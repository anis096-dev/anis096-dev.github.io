<?php

declare(strict_types=1);

use App\Models\Project;
use App\Models\User;
use App\Support\DemoAdmin;
use App\Support\StaticExport;
use Illuminate\Support\Facades\Hash;
use Spatie\Export\Exporter;

it('seeds the demo account alongside the primary administrator', function () {
    $this->seed();

    $demo = User::where('email', DemoAdmin::EMAIL)->firstOrFail();

    expect($demo->is_admin)->toBeTrue()
        ->and($demo->email_verified_at)->not->toBeNull()
        ->and(Hash::check(DemoAdmin::PASSWORD, $demo->password))->toBeTrue()
        ->and(User::where('email', 'anis.aw0096@gmail.com')->exists())->toBeTrue();
});

it('renders the recruiter demo credentials panel on the login page', function () {
    $this->seed();

    $this->get('/login')
        ->assertOk()
        ->assertSee('Recruiter Demo Access')
        ->assertSee(DemoAdmin::EMAIL)
        ->assertSee(DemoAdmin::PASSWORD)
        ->assertSee('Fill &amp; Enter Demo', false);

    $this->get('/login?expired=1')
        ->assertOk()
        ->assertSee('Demo session expired after 10 minutes. All sandbox changes have been reset.');
});

it('renders a backend-free demo login page for static exports', function () {
    $this->seed();

    $this->withHeader(StaticExport::HEADER, 'true')
        ->get('/login')
        ->assertOk()
        ->assertSee('Recruiter Demo Access')
        ->assertSee('x-data="demoLoginForm', false)
        ->assertSee('Demo session expired after 10 minutes. All sandbox changes have been reset.')
        ->assertSee('eHealth Online Appointment Platform')
        ->assertDontSee('wire:snapshot', false)
        ->assertDontSee('/livewire/livewire.js', false);
});

it('renders the tabbed admin sandbox with the banner and countdown', function () {
    $this->seed();

    $this->withHeader(StaticExport::HEADER, 'true')
        ->get('/admin')
        ->assertOk()
        ->assertSee('DEMO SANDBOX MODE')
        ->assertSee('role="timer"', false)
        ->assertSee('10:00')
        ->assertSee('Reset Data')
        ->assertSee('Logout')
        ->assertSee('demoAdminSandbox(', false)
        ->assertSee('eHealth Online Appointment Platform')
        ->assertSee('Teleconsultation platform inquiry')
        ->assertDontSee('wire:snapshot', false)
        ->assertDontSee('/livewire/livewire.js', false);
});

it('serves the sandbox to the demo account but keeps the real CMS for other administrators', function () {
    $this->seed();

    $this->actingAs(User::where('email', DemoAdmin::EMAIL)->firstOrFail())
        ->get('/admin')
        ->assertOk()
        ->assertSee('DEMO SANDBOX MODE');

    $this->actingAs(User::where('email', DemoAdmin::EMAIL)->firstOrFail())
        ->get('/admin/projects')
        ->assertRedirect(url('admin'));

    $this->actingAs(adminUser())
        ->get('/admin')
        ->assertOk()
        ->assertSee('wire:snapshot', false)
        ->assertDontSee('DEMO SANDBOX MODE');
});

it('exports the static login and admin pages without a PHP backend', function () {
    $this->seed();

    // The service provider only injects project slugs when the export command
    // is invoked from the CLI; mirror that here so the whole site is exported.
    app(Exporter::class)->paths(
        Project::query()
            ->pluck('slug')
            ->map(fn (string $slug): string => "projects/{$slug}")
            ->all(),
    );

    $this->artisan('export')->assertSuccessful();

    $login = base_path('dist/login/index.html');
    $admin = base_path('dist/admin/index.html');

    expect($login)->toBeFile()
        ->and($admin)->toBeFile()
        ->and(file_get_contents($login))->toContain('Recruiter Demo Access')
        ->and(file_get_contents($login))->not->toContain('wire:snapshot')
        ->and(file_get_contents($admin))->toContain('DEMO SANDBOX MODE')
        ->and(file_get_contents($admin))->not->toContain('wire:snapshot');
});
