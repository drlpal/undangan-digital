<?php

use App\Filament\Resources\Invitations\Pages\CreateInvitation;
use App\Filament\Resources\Invitations\Pages\EditInvitation;
use App\Filament\Resources\Invitations\Pages\ListInvitations;
use App\Models\Invitation;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('allows an admin to render list, create, and edit invitation pages', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['title' => 'Pernikahan Budi & Sari']);

    $this->actingAs($admin)
        ->get('/admin/invitations')
        ->assertOk();

    $this->actingAs($admin)
        ->get('/admin/invitations/create')
        ->assertOk();

    $this->actingAs($admin)
        ->get("/admin/invitations/{$invitation->getKey()}/edit")
        ->assertOk();

    Livewire::actingAs($admin)
        ->test(ListInvitations::class)
        ->assertCanSeeTableRecords([$invitation]);
});

it('creates an invitation with auto-generated slug and persists data across all four tabs', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)
        ->test(CreateInvitation::class)
        ->set('data.title', 'Pernikahan Dimas & Aulia')
        ->fillForm([
            'package_tier' => 'signature',
            'theme_id' => 'adat-kutai-v1',
            'status' => 'published',
            'photo_mode' => true,
            'guest_lock_enabled' => true,
            'couple_or_host' => [
                'groom_nickname' => 'Dimas',
                'groom_fullname' => 'Dimas Pratama, S.Kom.',
                'groom_parents' => 'Putra Bapak Hendra & Ibu Lina',
                'bride_nickname' => 'Aulia',
                'bride_fullname' => 'Aulia Rahma, S.E.',
                'bride_parents' => 'Putri Bapak Yusuf & Ibu Maya',
                'opening_text' => 'Dengan penuh syukur kami mengundang Anda.',
                'love_story' => [
                    [
                        'year' => '2022',
                        'title' => 'Pertemuan Pertama',
                        'story' => 'Bertemu di Samarinda.',
                    ],
                ],
            ],
            'theme_options' => [
                'accent_color' => '#C9A227',
                'motif' => 'ukiran-kutai',
            ],
            'custom_domain' => 'HTTPS://Dimas-Aulia.COM/',
            'google_sheet_webhook_url' => 'https://script.google.com/macros/s/abc123/exec',
        ])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertRedirect();

    $invitation = Invitation::where('slug', 'pernikahan-dimas-aulia')->firstOrFail();
    $rawWebhook = DB::table('invitations')->where('id', $invitation->id)->value('google_sheet_webhook_url');

    expect($invitation->package_tier)->toBe('signature');
    expect($invitation->theme_id)->toBe('adat-kutai-v1');
    expect($invitation->status)->toBe('published');
    expect($invitation->guest_lock_enabled)->toBeTrue();
    expect($invitation->couple_or_host['groom_nickname'])->toBe('Dimas');
    expect($invitation->couple_or_host['love_story'][0]['title'])->toBe('Pertemuan Pertama');
    expect($invitation->theme_options)->toBe([
        'accent_color' => '#C9A227',
        'motif' => 'ukiran-kutai',
    ]);
    expect($invitation->custom_domain)->toBe('dimas-aulia.com');
    expect($invitation->google_sheet_webhook_url)->toBe('https://script.google.com/macros/s/abc123/exec');
    expect($rawWebhook)->not->toBe('https://script.google.com/macros/s/abc123/exec');
    expect(strlen($invitation->client_dashboard_token))->toBe(64);
});

it('optimizes uploaded og_image and gallery images through ImageOptimizerService', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $ogFile = UploadedFile::fake()->image('cover.jpg', 1800, 1200);
    $galleryFile = UploadedFile::fake()->image('gallery-1.png', 1600, 1000);
    $svgFile = UploadedFile::fake()->createWithContent(
        'ornament.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><circle cx="50" cy="50" r="40"/></svg>'
    );

    Livewire::actingAs($admin)
        ->test(CreateInvitation::class)
        ->fillForm([
            'title' => 'Pernikahan Galeri Test',
            'slug' => 'galeri-test',
            'package_tier' => 'signature',
            'theme_id' => 'adat-kutai-v1',
            'status' => 'preview',
            'photo_mode' => true,
            'guest_lock_enabled' => false,
            'couple_or_host' => [
                'groom_nickname' => 'Raka',
                'groom_fullname' => 'Raka Wijaya',
            ],
            'media_assets' => [
                'og_image' => $ogFile,
                'gallery' => [$galleryFile],
                'illustrations' => [$svgFile],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $invitation = Invitation::where('slug', 'galeri-test')->firstOrFail();
    $ogPath = $invitation->media_assets['og_image'];
    $galleryPath = $invitation->media_assets['gallery'][0];
    $svgPath = $invitation->media_assets['illustrations'][0];

    Storage::disk('public')->assertExists($ogPath);
    Storage::disk('public')->assertExists($galleryPath);
    Storage::disk('public')->assertExists($svgPath);

    $ogContents = Storage::disk('public')->get($ogPath);
    $ogInfo = getimagesizefromstring($ogContents);
    $galleryContents = Storage::disk('public')->get($galleryPath);
    $galleryInfo = getimagesizefromstring($galleryContents);

    expect($ogPath)->toStartWith('invitations/galeri-test/og-')->toEndWith('.jpg');
    expect($ogInfo['mime'])->toBe('image/jpeg');
    expect($ogInfo[0])->toBe(1200);
    expect($ogInfo[1])->toBe(630);
    expect(strlen($ogContents))->toBeLessThan(200 * 1024);

    expect($galleryPath)->toStartWith('invitations/galeri-test/gallery/')->toEndWith('.webp');
    expect($galleryInfo['mime'])->toBe('image/webp');
    expect($galleryInfo[0])->toBeLessThanOrEqual(1080);
    expect(strlen($galleryContents))->toBeLessThan(200 * 1024);

    expect($svgPath)->toStartWith('invitations/galeri-test/illustrations/')->toEndWith('.svg');
});

it('displays clickable and copyable preview, link generator, and rsvp portal urls on the edit page', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['slug' => 'rizky-nadya']);

    $previewUrl = url('/rizky-nadya');
    $generatorUrl = url('/tools/generator/rizky-nadya');
    $rsvpUrl = url("/klien/rsvp/{$invitation->client_dashboard_token}");

    Livewire::actingAs($admin)
        ->test(EditInvitation::class, ['record' => $invitation->getKey()])
        ->assertSee($previewUrl)
        ->assertSee($generatorUrl)
        ->assertSee($rsvpUrl)
        ->assertSee('href="'.$previewUrl.'"', escape: false)
        ->assertSee('href="'.$generatorUrl.'"', escape: false)
        ->assertSee('href="'.$rsvpUrl.'"', escape: false)
        ->assertSee('target="_blank"', escape: false)
        ->assertSee('Buka')
        ->assertSee('Salin')
        ->assertSee('execCommand', escape: false)
        ->assertSee('Tautan preview disalin!')
        ->assertSee('Tautan link generator disalin!')
        ->assertSee('Tautan portal RSVP disalin!');
});

it('replicates an invitation with unique slug, copied media, events, and gifts without copying guests or rsvps', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    $source = Invitation::factory()->published()->create([
        'title' => 'Pernikahan Asli',
        'slug' => 'pernikahan-asli',
        'custom_domain' => 'asli.test',
        'media_assets' => [
            'og_image' => 'invitations/pernikahan-asli/og.jpg',
            'audio' => null,
            'gallery' => ['invitations/pernikahan-asli/gallery/1.webp'],
            'illustrations' => [],
        ],
    ]);

    Storage::disk('public')->put('invitations/pernikahan-asli/og.jpg', 'og-bytes');
    Storage::disk('public')->put('invitations/pernikahan-asli/gallery/1.webp', 'gallery-bytes');
    Storage::disk('public')->put('invitations/pernikahan-asli/qris.webp', 'qris-bytes');

    $source->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Nikah',
        'start_datetime' => '2027-02-14 08:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Masjid Agung',
        'address' => 'Jl. KH. Ahmad Muksin, Tenggarong',
        'maps_url' => 'https://maps.google.com/?q=Masjid+Agung+Tenggarong',
        'sort_order' => 1,
    ]);

    $source->gifts()->create([
        'provider_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder' => 'Rizky Pratama',
        'qris_image_path' => 'invitations/pernikahan-asli/qris.webp',
    ]);

    $guest = $source->guests()->create([
        'guest_name' => 'Tamu Privat',
        'allowed_sessions' => ['akad'],
        'max_pax' => 2,
    ]);

    $source->rsvps()->create([
        'guest_id' => $guest->id,
        'guest_name' => 'Tamu Privat',
        'attendance_status' => 'hadir',
        'pax_count' => 2,
        'message' => 'Selamat!',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'test-ip'),
    ]);

    Livewire::actingAs($admin)
        ->test(ListInvitations::class)
        ->callAction(TestAction::make('replicate')->table($source))
        ->assertNotified();

    $replica = Invitation::where('id', '!=', $source->id)->firstOrFail();

    expect($replica->slug)->toBe('pernikahan-asli-copy');
    expect($replica->title)->toBe('Pernikahan Asli (Salinan)');
    expect($replica->status)->toBe('preview');
    expect($replica->custom_domain)->toBeNull();
    expect($replica->client_dashboard_token)->not->toBe($source->client_dashboard_token);

    expect($replica->media_assets['og_image'])->toBe('invitations/pernikahan-asli-copy/og.jpg');
    expect($replica->media_assets['gallery'])->toBe(['invitations/pernikahan-asli-copy/gallery/1.webp']);
    Storage::disk('public')->assertExists('invitations/pernikahan-asli-copy/og.jpg');
    Storage::disk('public')->assertExists('invitations/pernikahan-asli-copy/gallery/1.webp');
    Storage::disk('public')->assertExists('invitations/pernikahan-asli-copy/qris.webp');

    expect($replica->events()->count())->toBe(1);
    expect($replica->gifts()->count())->toBe(1);
    expect($replica->gifts()->first()->qris_image_path)->toBe('invitations/pernikahan-asli-copy/qris.webp');
    expect($replica->guests()->count())->toBe(0);
    expect($replica->rsvps()->count())->toBe(0);
});

it('soft deletes and then force deletes an invitation while cleaning up its storage directory', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['slug' => 'hapus-permanen']);
    Storage::disk('public')->put('invitations/hapus-permanen/og.jpg', 'bytes');

    Livewire::actingAs($admin)
        ->test(ListInvitations::class)
        ->callAction(TestAction::make('delete')->table($invitation))
        ->assertNotified();

    $this->assertSoftDeleted($invitation);
    Storage::disk('public')->assertExists('invitations/hapus-permanen/og.jpg');

    Livewire::actingAs($admin)
        ->test(ListInvitations::class)
        ->filterTable('trashed', false)
        ->callAction(TestAction::make('forceDelete')->table($invitation))
        ->assertNotified();

    $this->assertModelMissing($invitation);
    Storage::disk('public')->assertMissing('invitations/hapus-permanen/og.jpg');
});

it('validates required fields, unique slug, and webhook url format', function () {
    $admin = User::factory()->admin()->create();
    Invitation::factory()->create(['slug' => 'slug-terpakai']);

    Livewire::actingAs($admin)
        ->test(CreateInvitation::class)
        ->fillForm([
            'title' => null,
            'slug' => 'slug-terpakai',
            'package_tier' => 'essential',
            'theme_id' => 'adat-kutai-v1',
            'status' => 'preview',
            'google_sheet_webhook_url' => 'not-a-valid-url',
        ])
        ->call('create')
        ->assertHasFormErrors([
            'title' => 'required',
            'slug' => 'unique',
            'google_sheet_webhook_url' => 'url',
        ]);
});
