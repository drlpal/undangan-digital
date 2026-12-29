<?php

use App\Models\Invitation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

it('renders an invitation with starter fallback, noindex header, https og image, and escaped guest name', function () {
    Storage::fake('public');

    $invitation = Invitation::factory()->published()->create([
        'slug' => 'rizky-nadya-test',
        'theme_id' => 'non-existent-theme-v1',
        'title' => 'Pernikahan Rizky & Nadya',
        'media_assets' => [
            'og_image' => 'invitations/rizky-nadya-test/og.jpg',
            'audio' => 'invitations/rizky-nadya-test/music.mp3',
            'gallery' => ['invitations/rizky-nadya-test/gallery/1.webp'],
            'illustrations' => [],
        ],
    ]);

    $event = $invitation->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Nikah',
        'start_datetime' => '2027-02-14 08:00:00',
        'end_datetime' => '2027-02-14 10:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Masjid Agung',
        'address' => 'Jl. KH. Ahmad Muksin',
        'maps_url' => 'https://maps.google.com/?q=Masjid',
        'sort_order' => 1,
    ]);

    $invitation->gifts()->create([
        'provider_name' => 'BCA',
        'account_number' => '1234567890',
        'account_holder' => 'Rizky Pratama',
        'qris_image_path' => null,
    ]);

    $response = $this->get('/rizky-nadya-test?to='.urlencode('<script>alert(1)</script> Bpk. Hendra'));

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('property="og:image"', escape: false)
        ->assertSee('https://', escape: false)
        ->assertSee('Bpk. Hendra')
        ->assertDontSee('<script>alert(1)</script>', escape: false)
        ->assertSee('id="countdown"', escape: false)
        ->assertSee('id="gallery"', escape: false)
        ->assertSee('Salin Nomor Rekening')
        ->assertSee(route('invitations.events.ics', ['slug' => $invitation->slug, 'event' => $event->id]), escape: false)
        ->assertSee('music.mp3', escape: false);

    $defaultGuestResponse = $this->get('/rizky-nadya-test');
    $defaultGuestResponse->assertOk()->assertSee('Kepada Yth. Tamu Undangan');
});

it('shows preview banner only for preview status and locks rsvp form when archived', function () {
    $preview = Invitation::factory()->create(['slug' => 'status-preview', 'status' => 'preview']);
    $published = Invitation::factory()->published()->create(['slug' => 'status-published']);
    $archived = Invitation::factory()->create(['slug' => 'status-archived', 'status' => 'archived']);

    $this->get('/status-preview')
        ->assertOk()
        ->assertSee('data-preview-banner', escape: false);

    $this->get('/status-published')
        ->assertOk()
        ->assertDontSee('data-preview-banner', escape: false)
        ->assertSee('name="website"', escape: false);

    $this->get('/status-archived')
        ->assertOk()
        ->assertDontSee('data-preview-banner', escape: false)
        ->assertSee('mode baca-saja')
        ->assertDontSee('name="attendance_status"', escape: false);
});

it('hides photo gallery and renders flat-vector illustrations when photo_mode is false', function () {
    Storage::fake('public');

    Invitation::factory()->published()->create([
        'slug' => 'no-photo-invitation',
        'photo_mode' => false,
        'media_assets' => [
            'og_image' => null,
            'audio' => null,
            'gallery' => ['invitations/no-photo-invitation/gallery/1.webp'],
            'illustrations' => ['invitations/no-photo-invitation/illustrations/motif.svg'],
        ],
    ]);

    $this->get('/no-photo-invitation')
        ->assertOk()
        ->assertDontSee('id="gallery"', escape: false)
        ->assertSee('id="illustrations"', escape: false)
        ->assertSee('motif.svg', escape: false);
});

it('filters event sessions when the sesi query parameter is provided', function () {
    $invitation = Invitation::factory()->published()->create(['slug' => 'split-session']);

    $invitation->events()->createMany([
        [
            'session_key' => 'akad',
            'event_name' => 'Akad Nikah Khusus',
            'start_datetime' => '2027-02-14 08:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. KH. Ahmad Muksin',
            'maps_url' => 'https://maps.google.com/?q=Masjid',
            'sort_order' => 1,
        ],
        [
            'session_key' => 'resepsi',
            'event_name' => 'Resepsi Malam',
            'start_datetime' => '2027-02-14 19:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Ballroom Hotel',
            'address' => 'Jl. Sudirman',
            'maps_url' => 'https://maps.google.com/?q=Ballroom',
            'sort_order' => 2,
        ],
    ]);

    $this->get('/split-session?sesi=resepsi')
        ->assertOk()
        ->assertSee('Resepsi Malam')
        ->assertDontSee('Akad Nikah Khusus');
});

it('protects private invitations with guest lock and restricts sessions and pax count for valid tokens', function () {
    $invitation = Invitation::factory()->published()->create([
        'slug' => 'private-wedding',
        'guest_lock_enabled' => true,
    ]);

    $invitation->events()->createMany([
        [
            'session_key' => 'akad',
            'event_name' => 'Akad Rahasia',
            'start_datetime' => '2027-02-14 08:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Lokasi Rahasia Akad',
            'address' => 'Alamat Rahasia',
            'maps_url' => 'https://maps.google.com/?q=Akad',
            'sort_order' => 1,
        ],
        [
            'session_key' => 'resepsi',
            'event_name' => 'Resepsi Terbuka',
            'start_datetime' => '2027-02-14 11:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Gedung Resepsi',
            'address' => 'Alamat Resepsi',
            'maps_url' => 'https://maps.google.com/?q=Resepsi',
            'sort_order' => 2,
        ],
    ]);

    $invitation->gifts()->create([
        'provider_name' => 'BCA',
        'account_number' => '999888777666',
        'account_holder' => 'Owner Privat',
    ]);

    $guest = $invitation->guests()->create([
        'guest_name' => 'Tamu VIP',
        'allowed_sessions' => ['resepsi'],
        'max_pax' => 2,
    ]);

    $this->get('/private-wedding')
        ->assertForbidden()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Undangan Privat')
        ->assertDontSee('Lokasi Rahasia Akad')
        ->assertDontSee('999888777666');

    $this->get('/private-wedding?k=TOKEN-SALAH')
        ->assertForbidden()
        ->assertDontSee('Gedung Resepsi');

    $this->get("/private-wedding?k={$guest->token}")
        ->assertOk()
        ->assertSee('Kepada Yth. Tamu VIP')
        ->assertSee('Resepsi Terbuka')
        ->assertDontSee('Akad Rahasia')
        ->assertSee('value="2"', escape: false)
        ->assertDontSee('value="3"', escape: false);
});

it('renders cleanly when theme_options is null', function () {
    Invitation::factory()->published()->create([
        'slug' => 'null-theme-options',
        'theme_options' => null,
    ]);

    $this->get('/null-theme-options')
        ->assertOk()
        ->assertSee('--theme-accent: #1f2937;', escape: false);
});

it('downloads a valid rfc 5545 ics file converted to utc and returns 404 for cross-invitation events', function () {
    $invitation = Invitation::factory()->published()->create([
        'slug' => 'ics-wedding',
        'title' => 'Pernikahan Adi & Bella',
    ]);

    $otherInvitation = Invitation::factory()->published()->create(['slug' => 'other-wedding']);

    $event = $invitation->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Nikah',
        'start_datetime' => '2027-02-14 08:00:00',
        'end_datetime' => '2027-02-14 10:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Masjid Agung',
        'address' => 'Tenggarong, Kutai Kartanegara',
        'maps_url' => 'https://maps.google.com/?q=Masjid',
        'sort_order' => 1,
    ]);

    $otherEvent = $otherInvitation->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Lain',
        'start_datetime' => '2027-03-01 09:00:00',
        'timezone' => 'WIB',
        'venue_name' => 'Gedung Lain',
        'address' => 'Jakarta',
        'maps_url' => 'https://maps.google.com/?q=Jakarta',
        'sort_order' => 1,
    ]);

    $response = $this->get("/ics-wedding/events/{$event->id}/ics");

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    $content = $response->getContent();

    expect($content)->toContain('BEGIN:VCALENDAR')
        ->toContain('BEGIN:VEVENT')
        ->toContain('DTSTART:20270214T000000Z')
        ->toContain('DTEND:20270214T020000Z')
        ->toContain('SUMMARY:Pernikahan Adi & Bella - Akad Nikah')
        ->toContain('END:VCALENDAR');

    $this->get("/ics-wedding/events/{$otherEvent->id}/ics")
        ->assertNotFound();
});

it('resolves custom domains to the matching invitation at root, caches the id, and returns 404 for unknown hosts', function () {
    config(['app.main_domain' => 'studio.test']);
    Cache::flush();

    $invitation = Invitation::factory()->published()->create([
        'slug' => 'domain-client',
        'custom_domain' => 'budiani.my.id',
        'title' => 'Pernikahan Budi & Ani',
    ]);

    $this->get('http://budiani.my.id/')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Pernikahan Budi &amp; Ani', escape: false);

    expect(Cache::get('invitation:domain:budiani.my.id'))->toBe($invitation->id);

    $this->get('http://tidak-terdaftar.my.id/')
        ->assertNotFound();

    expect(Cache::get('invitation:domain:tidak-terdaftar.my.id'))->toBe(0);
});
