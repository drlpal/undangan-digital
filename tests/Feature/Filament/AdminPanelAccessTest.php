<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('redirects unauthenticated visitors from the admin panel to login', function () {
    $this->get('/admin')
        ->assertRedirect(route('filament.admin.auth.login'));
});

it('allows an admin user to access the admin panel', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin')
        ->assertOk();
});

it('returns 403 when a non-admin user accesses the admin panel', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

it('returns 403 for a non-admin user even in the local environment', function () {
    config(['app.env' => 'local']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get('/admin')
        ->assertForbidden();
});

it('evaluates canAccessPanel strictly from the is_admin flag', function () {
    $panel = Filament::getPanel('admin');
    $admin = User::factory()->admin()->make();
    $user = User::factory()->make();

    expect($admin)->toBeInstanceOf(FilamentUser::class);
    expect($admin->canAccessPanel($panel))->toBeTrue();
    expect($user->canAccessPanel($panel))->toBeFalse();
});
