<?php

use App\Filament\Pages\ThemeOverviewPage;
use App\Models\User;
use App\Services\ThemeRegistry;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('allows an admin to view registered themes excluding _starter', function () {
    $admin = User::factory()->admin()->create();
    app(ThemeRegistry::class)->clearCache();

    $this->actingAs($admin)
        ->get(ThemeOverviewPage::getUrl())
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(ThemeOverviewPage::class)
        ->assertOk()
        ->assertSee('Adat Kutai Modern')
        ->assertSee('adat-kutai-v1')
        ->assertDontSee('Starter Theme (Boilerplate)');
});

it('forbids non-admin users from accessing ThemeOverviewPage', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(ThemeOverviewPage::getUrl())
        ->assertForbidden();
});

it('clears stale theme cache and reloads registered themes from disk', function () {
    $admin = User::factory()->admin()->create();

    Cache::put(ThemeRegistry::CACHE_KEY, [
        [
            'theme_id' => 'stale-theme',
            'display_name' => 'Stale Cached Theme',
            'version' => '0.1.0',
            'category' => 'editorial',
            'eligible_packages' => ['essential'],
            'supports_no_photo' => true,
            'demo_slug' => 'demo-stale',
            'thumbnail_path' => 'images/stale.webp',
            'is_active_in_catalog' => true,
        ],
    ], 3600);

    Livewire::actingAs($admin)
        ->test(ThemeOverviewPage::class)
        ->assertSee('Stale Cached Theme')
        ->callAction('clearThemeCache')
        ->assertNotified()
        ->assertDontSee('Stale Cached Theme')
        ->assertSee('Adat Kutai Modern');
});

it('filters and searches themes in ThemeOverviewPage', function () {
    $admin = User::factory()->admin()->create();

    Cache::put(ThemeRegistry::CACHE_KEY, [
        [
            'theme_id' => 'active-editorial',
            'display_name' => 'Active Editorial',
            'version' => '1.0.0',
            'category' => 'editorial',
            'eligible_packages' => ['essential'],
            'supports_no_photo' => true,
            'demo_slug' => 'demo-active',
            'thumbnail_path' => 'images/active.webp',
            'is_active_in_catalog' => true,
        ],
        [
            'theme_id' => 'archived-floral',
            'display_name' => 'Archived Floral',
            'version' => '1.0.0',
            'category' => 'flat-vector',
            'eligible_packages' => ['signature'],
            'supports_no_photo' => false,
            'demo_slug' => 'demo-archived',
            'thumbnail_path' => 'images/archived.webp',
            'is_active_in_catalog' => false,
        ],
    ], 3600);

    try {
        Livewire::actingAs($admin)
            ->test(ThemeOverviewPage::class)
            ->filterTable('is_active_in_catalog', '1')
            ->assertSee('Active Editorial')
            ->assertDontSee('Archived Floral')
            ->resetTableFilters()
            ->searchTable('Floral')
            ->assertSee('Archived Floral')
            ->assertDontSee('Active Editorial');
    } finally {
        app(ThemeRegistry::class)->clearCache();
    }
});
