<?php

use App\Models\Invitation;
use App\Services\ThemeRegistry;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;

uses(LazilyRefreshDatabase::class);

it('renders the studio catalog at root without noindex, showing workspace active themes, packages, addons, and whatsapp cta', function () {
    config([
        'app.main_domain' => 'studio.test',
        'app.studio_whatsapp' => '62812-3456-7890',
    ]);

    $response = $this->get('http://studio.test/');

    $response->assertOk()
        ->assertHeaderMissing('X-Robots-Tag')
        ->assertSee('Adat Kutai Modern')
        ->assertSee('Tersedia Tanpa Foto')
        ->assertSee('/demo-adat-kutai?to=Nama+Anda', escape: false)
        ->assertSee('Essential')
        ->assertSee('Rp199.000')
        ->assertSee('Signature')
        ->assertSee('Rp349.000')
        ->assertSee('Exclusive')
        ->assertSee('Rp549.000')
        ->assertSee('Guest Lock Token Privat')
        ->assertSee('Custom Domain Pribadi')
        ->assertSee('https://wa.me/6281234567890?text=', escape: false);
});

it('dynamically includes only active non-underscore themes from ThemeRegistry', function () {
    $tempDir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'theme-catalog-test-'.uniqid();

    try {
        File::makeDirectory($tempDir.DIRECTORY_SEPARATOR.'_starter', 0755, true);
        File::put($tempDir.DIRECTORY_SEPARATOR.'_starter'.DIRECTORY_SEPARATOR.'meta.json', json_encode([
            'theme_id' => '_starter',
            'display_name' => 'Starter Internal',
            'version' => '1.0.0',
            'category' => 'editorial',
            'eligible_packages' => ['essential'],
            'supports_no_photo' => true,
            'demo_slug' => 'demo-starter',
            'thumbnail_path' => 'images/themes/_starter/thumb.webp',
            'is_active_in_catalog' => true,
        ]));

        File::makeDirectory($tempDir.DIRECTORY_SEPARATOR.'editorial-demo-v1', 0755, true);
        File::put($tempDir.DIRECTORY_SEPARATOR.'editorial-demo-v1'.DIRECTORY_SEPARATOR.'meta.json', json_encode([
            'theme_id' => 'editorial-demo-v1',
            'display_name' => 'Editorial Minimalis Demo',
            'version' => '1.0.0',
            'category' => 'editorial',
            'eligible_packages' => ['essential', 'signature'],
            'supports_no_photo' => true,
            'demo_slug' => 'demo-editorial',
            'thumbnail_path' => 'images/themes/editorial-demo-v1/thumb.webp',
            'is_active_in_catalog' => true,
        ]));

        File::makeDirectory($tempDir.DIRECTORY_SEPARATOR.'arsip-tema-v1', 0755, true);
        File::put($tempDir.DIRECTORY_SEPARATOR.'arsip-tema-v1'.DIRECTORY_SEPARATOR.'meta.json', json_encode([
            'theme_id' => 'arsip-tema-v1',
            'display_name' => 'Tema Arsip Nonaktif',
            'version' => '1.0.0',
            'category' => 'seasonal',
            'eligible_packages' => ['exclusive'],
            'supports_no_photo' => false,
            'demo_slug' => 'demo-arsip',
            'thumbnail_path' => 'images/themes/arsip-tema-v1/thumb.webp',
            'is_active_in_catalog' => false,
        ]));

        $this->app->instance(ThemeRegistry::class, new ThemeRegistry($tempDir));

        $this->get('/')
            ->assertOk()
            ->assertSee('Editorial Minimalis Demo')
            ->assertSee('/demo-editorial?to=Nama+Anda', escape: false)
            ->assertSee('Tersedia Tanpa Foto')
            ->assertDontSee('Starter Internal')
            ->assertDontSee('Tema Arsip Nonaktif');
    } finally {
        File::deleteDirectory($tempDir);
    }
});

it('still resolves client custom domains at root with noindex header instead of showing the catalog', function () {
    config(['app.main_domain' => 'studio.test']);
    Cache::flush();

    Invitation::factory()->published()->create([
        'slug' => 'custom-domain-catalog-check',
        'custom_domain' => 'clientwedding.my.id',
        'title' => 'Pernikahan Eksklusif Klien',
    ]);

    $this->get('http://clientwedding.my.id/')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Pernikahan Eksklusif Klien')
        ->assertDontSee('Katalog Tema Live');
});
