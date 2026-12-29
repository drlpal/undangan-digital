<?php

use App\Models\Invitation;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders the link generator with noindex header, placeholders, whatsapp deep link, and subfolder base url', function () {
    $invitation = Invitation::factory()->published()->create([
        'slug' => 'andi-siti',
        'title' => 'Pernikahan Andi & Siti',
        'package_tier' => 'signature',
        'custom_domain' => null,
    ]);

    $response = $this->get("/tools/generator/{$invitation->slug}");

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Pernikahan Andi &amp; Siti', escape: false)
        ->assertSee('[NAMA_TAMU]')
        ->assertSee('[LINK_UNDANGAN]')
        ->assertSee('https://wa.me/?text=', escape: false)
        ->assertSee(route('invitations.show', $invitation->slug), escape: false)
        ->assertSee('disabled', escape: false);
});

it('uses the https custom domain as base url when configured on the invitation', function () {
    $invitation = Invitation::factory()->published()->create([
        'slug' => 'budi-ani-domain',
        'title' => 'Pernikahan Budi & Ani',
        'custom_domain' => 'BudiAni.My.Id',
    ]);

    $this->get("/tools/generator/{$invitation->slug}")
        ->assertOk()
        ->assertSee('https://budiani.my.id', escape: false)
        ->assertSee('Custom Domain');
});

it('enables ordered event session options for exclusive package invitations and disables them for lower tiers', function () {
    $exclusive = Invitation::factory()->published()->create([
        'slug' => 'exclusive-gen',
        'package_tier' => 'exclusive',
    ]);

    $exclusive->events()->createMany([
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
        [
            'session_key' => 'akad',
            'event_name' => 'Akad Nikah',
            'start_datetime' => '2027-02-14 08:00:00',
            'timezone' => 'WITA',
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. KH. Ahmad Muksin',
            'maps_url' => 'https://maps.google.com/?q=Masjid',
            'sort_order' => 1,
        ],
    ]);

    $essential = Invitation::factory()->published()->create([
        'slug' => 'essential-gen',
        'package_tier' => 'essential',
    ]);

    $essential->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Sederhana',
        'start_datetime' => '2027-02-14 08:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Rumah Mempelai',
        'address' => 'Jl. Melati',
        'maps_url' => 'https://maps.google.com/?q=Rumah',
        'sort_order' => 1,
    ]);

    $this->get('/tools/generator/exclusive-gen')
        ->assertOk()
        ->assertSeeInOrder(['Akad Nikah (akad)', 'Resepsi Malam (resepsi)'])
        ->assertDontSee('disabled="disabled"', escape: false);

    $this->get('/tools/generator/essential-gen')
        ->assertOk()
        ->assertSee('khusus Paket Exclusive');
});

it('returns 404 for an unknown invitation slug', function () {
    $this->get('/tools/generator/slug-tidak-ada')
        ->assertNotFound();
});
