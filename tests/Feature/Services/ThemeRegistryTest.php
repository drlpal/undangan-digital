<?php

use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationGift;
use App\Models\InvitationGuest;
use App\Models\Rsvp;
use App\Services\ThemeRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Create an isolated temporary themes directory for registry scanning tests.
 */
function createTempThemesDirectory(): string
{
    $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'themes-registry-'.bin2hex(random_bytes(8));
    File::makeDirectory($directory, recursive: true);

    return $directory;
}

/**
 * Write a theme meta.json payload into the given base themes directory.
 *
 * @param  array<string, mixed>|string  $content
 */
function writeThemeMeta(string $basePath, string $folderName, array|string $content): void
{
    $themeDir = $basePath.DIRECTORY_SEPARATOR.$folderName;
    File::makeDirectory($themeDir, recursive: true);

    $payload = is_array($content) ? json_encode($content, JSON_THROW_ON_ERROR) : $content;
    File::put($themeDir.DIRECTORY_SEPARATOR.'meta.json', $payload);
}

/**
 * Build a valid theme meta.json array with optional overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validThemeMeta(array $overrides = []): array
{
    return array_merge([
        'theme_id' => 'editorial-ivory',
        'display_name' => 'Editorial Ivory',
        'version' => '1.0.0',
        'category' => 'editorial',
        'eligible_packages' => ['essential', 'signature'],
        'supports_no_photo' => true,
        'demo_slug' => 'demo-editorial-ivory',
        'thumbnail_path' => 'images/themes/editorial-ivory/thumbnail.webp',
        'is_active_in_catalog' => true,
    ], $overrides);
}

it('scans workspace themes, includes adat-kutai-v1, and excludes _starter', function () {
    $registry = app(ThemeRegistry::class);
    $registry->clearCache();

    $themes = $registry->all();

    expect($themes->pluck('theme_id')->all())->toContain('adat-kutai-v1');
    expect($themes->pluck('theme_id')->all())->not->toContain('_starter');
});

it('excludes underscore-prefixed folders, skips invalid metadata, and sorts by display_name', function () {
    $tempPath = createTempThemesDirectory();

    try {
        writeThemeMeta($tempPath, '_starter', validThemeMeta(['theme_id' => '_starter', 'display_name' => 'Starter']));
        writeThemeMeta($tempPath, '_draft-theme', validThemeMeta(['theme_id' => '_draft-theme', 'display_name' => 'Draft']));
        writeThemeMeta($tempPath, 'broken-json', '{invalid json');
        writeThemeMeta($tempPath, 'invalid-category', validThemeMeta(['theme_id' => 'invalid-category', 'category' => 'unknown']));
        writeThemeMeta($tempPath, 'zeta-theme', validThemeMeta(['theme_id' => 'zeta-theme', 'display_name' => 'Zeta Classic']));
        writeThemeMeta($tempPath, 'alpha-theme', validThemeMeta(['theme_id' => 'alpha-theme', 'display_name' => 'Alpha Minimal']));

        $registry = new ThemeRegistry($tempPath);
        $themes = $registry->all();

        expect($themes->pluck('theme_id')->all())->toBe(['alpha-theme', 'zeta-theme']);
    } finally {
        File::deleteDirectory($tempPath);
    }
});

it('returns only active catalog themes from activeInCatalog', function () {
    $tempPath = createTempThemesDirectory();

    try {
        writeThemeMeta($tempPath, 'active-one', validThemeMeta([
            'theme_id' => 'active-one',
            'display_name' => 'Active One',
            'is_active_in_catalog' => true,
        ]));
        writeThemeMeta($tempPath, 'legacy-one', validThemeMeta([
            'theme_id' => 'legacy-one',
            'display_name' => 'Legacy One',
            'is_active_in_catalog' => false,
        ]));

        $registry = new ThemeRegistry($tempPath);

        expect($registry->activeInCatalog()->pluck('theme_id')->all())->toBe(['active-one']);
    } finally {
        File::deleteDirectory($tempPath);
    }
});

it('finds a registered theme by theme_id and returns null for unknown or underscore-prefixed themes', function () {
    $tempPath = createTempThemesDirectory();

    try {
        writeThemeMeta($tempPath, '_starter', validThemeMeta(['theme_id' => '_starter']));
        writeThemeMeta($tempPath, 'modern-sage', validThemeMeta([
            'theme_id' => 'modern-sage',
            'display_name' => 'Modern Sage',
        ]));

        $registry = new ThemeRegistry($tempPath);

        expect($registry->find('modern-sage'))->toMatchArray([
            'theme_id' => 'modern-sage',
            'display_name' => 'Modern Sage',
        ]);
        expect($registry->find('does-not-exist'))->toBeNull();
        expect($registry->find('_starter'))->toBeNull();
    } finally {
        File::deleteDirectory($tempPath);
    }
});

it('formats select options for filament and supports package tier and catalog filtering', function () {
    $tempPath = createTempThemesDirectory();

    try {
        writeThemeMeta($tempPath, 'alpha', validThemeMeta([
            'theme_id' => 'alpha',
            'display_name' => 'Alpha Essential',
            'eligible_packages' => ['essential'],
            'is_active_in_catalog' => true,
        ]));
        writeThemeMeta($tempPath, 'beta', validThemeMeta([
            'theme_id' => 'beta',
            'display_name' => 'Beta Signature',
            'eligible_packages' => ['signature', 'exclusive'],
            'is_active_in_catalog' => true,
        ]));
        writeThemeMeta($tempPath, 'gamma', validThemeMeta([
            'theme_id' => 'gamma',
            'display_name' => 'Gamma Hidden Signature',
            'eligible_packages' => ['signature'],
            'is_active_in_catalog' => false,
        ]));

        $registry = new ThemeRegistry($tempPath);

        expect($registry->asSelectOptions())->toBe([
            'alpha' => 'Alpha Essential',
            'beta' => 'Beta Signature',
            'gamma' => 'Gamma Hidden Signature',
        ]);
        expect($registry->asSelectOptions(packageTier: 'signature'))->toBe([
            'beta' => 'Beta Signature',
            'gamma' => 'Gamma Hidden Signature',
        ]);
        expect($registry->asSelectOptions(packageTier: 'signature', onlyActiveInCatalog: true))->toBe([
            'beta' => 'Beta Signature',
        ]);
    } finally {
        File::deleteDirectory($tempPath);
    }
});

it('caches scanned themes as a plain array and refreshes only after clearing cache', function () {
    $tempPath = createTempThemesDirectory();
    $expectedCacheKey = ThemeRegistry::CACHE_KEY.':'.md5($tempPath);

    try {
        writeThemeMeta($tempPath, 'first-theme', validThemeMeta([
            'theme_id' => 'first-theme',
            'display_name' => 'First Theme',
        ]));

        $registry = new ThemeRegistry($tempPath);

        expect($registry->all()->pluck('theme_id')->all())->toBe(['first-theme']);
        expect(Cache::get($expectedCacheKey))->toBeArray();

        writeThemeMeta($tempPath, 'second-theme', validThemeMeta([
            'theme_id' => 'second-theme',
            'display_name' => 'Second Theme',
        ]));

        expect($registry->all()->pluck('theme_id')->all())->toBe(['first-theme']);

        $registry->clearCache();

        expect($registry->all()->pluck('theme_id')->all())->toBe(['first-theme', 'second-theme']);
    } finally {
        Cache::forget($expectedCacheKey);
        File::deleteDirectory($tempPath);
    }
});

it('provides valid _starter boilerplate files and renders the layout safely without database queries', function () {
    Storage::fake('public');

    $metaPath = resource_path('views/themes/_starter/meta.json');
    $cssPath = resource_path('views/themes/_starter/theme.css');

    $meta = json_decode(File::get($metaPath), true);

    expect($meta)->toBeArray();
    expect(array_keys($meta))->toContain(...ThemeRegistry::REQUIRED_FIELDS);
    expect($meta['is_active_in_catalog'])->toBeFalse();
    expect(trim(File::get($cssPath)))->not->toBe('');

    $invitation = Invitation::make([
        'slug' => 'demo-starter',
        'title' => 'Pernikahan <script>alert(1)</script> Rizky & Nadya',
        'theme_id' => '_starter',
        'theme_options' => ['accent_color' => 'red; background:url(x)'],
        'photo_mode' => false,
        'couple_or_host' => [
            'groom_nickname' => 'Rizky',
            'groom_fullname' => 'Rizky Pratama',
            'bride_nickname' => 'Nadya',
            'bride_fullname' => 'Nadya Putri',
            'opening_text' => 'Mohon doa restu.',
            'love_story' => [
                ['year' => '2023', 'title' => 'Pertama Bertemu', 'story' => 'Di Samarinda.'],
            ],
        ],
        'media_assets' => [
            'og_image' => 'invitations/demo-starter/og.jpg',
            'gallery' => ['invitations/demo-starter/gallery-1.webp'],
        ],
    ]);

    $invitation->setRelation('events', collect([
        InvitationEvent::make([
            'event_name' => 'Akad Nikah',
            'start_datetime' => '2027-02-14 08:00:00',
            'end_datetime' => '2027-02-14 10:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Masjid Agung',
            'maps_url' => 'javascript:alert(1)',
        ]),
    ]));
    $invitation->setRelation('gifts', collect([
        InvitationGift::make([
            'provider_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'Rizky Pratama',
        ]),
    ]));
    $invitation->setRelation('rsvps', collect([
        Rsvp::make([
            'guest_name' => 'Budi',
            'attendance_status' => 'hadir',
            'message' => 'Selamat!',
            'is_visible' => true,
        ]),
        Rsvp::make([
            'guest_name' => 'Hidden Guest',
            'attendance_status' => 'hadir',
            'message' => 'Disembunyikan',
            'is_visible' => false,
        ]),
    ]));

    $guest = InvitationGuest::make(['guest_name' => 'Tamu Undangan']);

    $queriesExecuted = 0;
    DB::listen(function () use (&$queriesExecuted): void {
        $queriesExecuted++;
    });

    $html = view('themes._starter.layout', [
        'invitation' => $invitation,
        'guest' => $guest,
    ])->render();

    expect($queriesExecuted)->toBe(0);
    expect($html)->toContain('property="og:image"');
    expect($html)->toContain('Rizky Pratama');
    expect($html)->toContain('Nadya Putri');
    expect($html)->toContain('Kepada Yth. Tamu Undangan');
    expect($html)->toContain('--theme-accent: #1f2937;');
    expect($html)->not->toContain('<script>alert(1)</script>');
    expect($html)->not->toContain('javascript:alert(1)');
    expect($html)->not->toContain('id="gallery"');
    expect($html)->not->toContain('Hidden Guest');
});
