<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature', 'Unit');

function adminUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'name' => 'Anis Awadi',
        'email' => 'admin@example.com',
        'is_admin' => true,
        'email_verified_at' => now(),
    ], $attributes));
}

function regularUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'is_admin' => false,
        'email_verified_at' => now(),
    ], $attributes));
}
