<?php

declare(strict_types=1);

use App\Models\User;

$adminRoutes = [
    'admin.dashboard',
    'admin.projects',
    'admin.skills',
    'admin.experience',
    'admin.educations',
    'admin.profile',
    'admin.messages',
];

it('redirects guests to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with($adminRoutes);

it('forbids authenticated non-administrators', function (string $route) {
    $this->actingAs(regularUser())->get(route($route))->assertForbidden();
})->with($adminRoutes);

it('redirects unverified users to the verification notice', function () {
    $user = User::factory()->unverified()->create(['is_admin' => true]);

    $this->actingAs($user)
        ->get(route('admin.dashboard'))
        ->assertRedirect(route('verification.notice'));

    $this->get(route('verification.notice'))->assertOk()->assertSee('Verify your email address');
});

it('lets a verified administrator access every CMS page', function (string $route) {
    $this->seed();
    $this->actingAs(adminUser());

    $this->get(route($route))->assertOk();
})->with($adminRoutes);

it('shows dashboard statistics and the unread badge to administrators', function () {
    $this->seed();
    $admin = adminUser();
    $this->actingAs($admin);

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Projects')
        ->assertSee('Unread messages')
        ->assertSee($admin->email)
        ->assertSee('Anis Awadi');

    $this->get(route('admin.messages'))->assertOk()->assertSee('Teleconsultation platform inquiry');
});

it('logs users out and returns them to the public portfolio', function () {
    $this->actingAs(adminUser());

    $this->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});
