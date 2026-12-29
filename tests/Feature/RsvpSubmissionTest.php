<?php

use App\Jobs\SyncRsvpToGoogleSheetJob;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    RateLimiter::clear(sha1('127.0.0.1'));
});

it('rejects rsvp submission without a csrf token with 419', function () {
    Invitation::factory()->published()->create(['slug' => 'csrf-check']);

    $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    $this->postJson('/api/invitations/csrf-check/rsvp', [
        'guest_name' => 'Tanpa CSRF',
        'attendance_status' => 'hadir',
        'pax_count' => 1,
    ])
        ->assertStatus(419);
});

it('stores sanitized rsvp with hashed ip, omits ip_hash from json, and dispatches sheet sync only when webhook is configured', function () {
    Queue::fake([SyncRsvpToGoogleSheetJob::class]);

    $withWebhook = Invitation::factory()->published()->create([
        'slug' => 'with-webhook',
        'google_sheet_webhook_url' => 'https://script.google.com/macros/s/demo/exec',
    ]);

    $withoutWebhook = Invitation::factory()->published()->create([
        'slug' => 'without-webhook',
        'google_sheet_webhook_url' => null,
    ]);

    $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.1'])
        ->postJson('/api/invitations/with-webhook/rsvp', [
            'guest_name' => '<b>Budi</b><script>alert(1)</script>',
            'attendance_status' => 'hadir',
            'pax_count' => 2,
            'session_label' => 'Resepsi',
            'message' => 'Selamat <script>bad()</script> berbahagia!',
            'website' => '',
        ]);

    $response->assertCreated()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertJsonPath('rsvp.guest_name', 'Budi')
        ->assertJsonPath('rsvp.message', 'Selamat berbahagia!')
        ->assertJsonMissingPath('rsvp.ip_hash');

    $saved = Rsvp::where('invitation_id', $withWebhook->id)->firstOrFail();
    expect($saved->ip_hash)->toBe(hash('sha256', '198.51.100.1'.config('app.key')));
    expect($saved->is_visible)->toBeTrue();

    Queue::assertPushed(SyncRsvpToGoogleSheetJob::class, 1);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.2'])
        ->postJson('/api/invitations/without-webhook/rsvp', [
            'guest_name' => 'Ani',
            'attendance_status' => 'tidak_hadir',
            'pax_count' => 3,
        ])
        ->assertCreated()
        ->assertJsonPath('rsvp.pax_count', 0);

    Queue::assertPushed(SyncRsvpToGoogleSheetJob::class, 1);
    expect(Rsvp::where('invitation_id', $withoutWebhook->id)->firstOrFail()->pax_count)->toBe(0);
});

it('rejects honeypot spam, excessive pax count, archived invitations, and invalid guest lock tokens', function () {
    $open = Invitation::factory()->published()->create(['slug' => 'open-rsvp']);
    $archived = Invitation::factory()->create(['slug' => 'archived-rsvp', 'status' => 'archived']);
    $locked = Invitation::factory()->published()->create([
        'slug' => 'locked-rsvp',
        'guest_lock_enabled' => true,
    ]);
    $guest = $locked->guests()->create([
        'guest_name' => 'Tamu Terdaftar',
        'max_pax' => 2,
    ]);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->postJson('/api/invitations/open-rsvp/rsvp', [
            'guest_name' => 'Bot',
            'attendance_status' => 'hadir',
            'pax_count' => 1,
            'website' => 'https://spam.example',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['website']);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])
        ->postJson('/api/invitations/locked-rsvp/rsvp', [
            'guest_name' => 'Tamu Terdaftar',
            'attendance_status' => 'hadir',
            'pax_count' => 3,
            'guest_token' => $guest->token,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['pax_count']);

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.12'])
        ->postJson('/api/invitations/archived-rsvp/rsvp', [
            'guest_name' => 'Tamu Telat',
            'attendance_status' => 'hadir',
            'pax_count' => 1,
        ])
        ->assertForbidden();

    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.13'])
        ->postJson('/api/invitations/locked-rsvp/rsvp', [
            'guest_name' => 'Penyusup',
            'attendance_status' => 'hadir',
            'pax_count' => 1,
            'guest_token' => 'INVALID',
        ])
        ->assertForbidden();
});

it('rate limits rsvp submissions to 5 requests per ip within 10 minutes', function () {
    Invitation::factory()->published()->create(['slug' => 'throttle-test']);

    for ($i = 1; $i <= 5; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
            ->postJson('/api/invitations/throttle-test/rsvp', [
                'guest_name' => "Tamu {$i}",
                'attendance_status' => 'hadir',
                'pax_count' => 1,
            ])
            ->assertCreated();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.50'])
        ->postJson('/api/invitations/throttle-test/rsvp', [
            'guest_name' => 'Tamu 6',
            'attendance_status' => 'hadir',
            'pax_count' => 1,
        ])
        ->assertTooManyRequests();
});

it('posts rsvp payload to the configured google sheet webhook in SyncRsvpToGoogleSheetJob', function () {
    Http::preventStrayRequests();
    Http::fake([
        'https://script.google.com/macros/s/demo/exec' => Http::response(['status' => 'ok'], 200),
    ]);

    $invitation = Invitation::factory()->published()->create([
        'slug' => 'sheet-sync-test',
        'google_sheet_webhook_url' => 'https://script.google.com/macros/s/demo/exec',
    ]);

    $rsvp = $invitation->rsvps()->create([
        'guest_name' => 'Dewi Lestari',
        'attendance_status' => 'hadir',
        'pax_count' => 2,
        'session_label' => 'Resepsi',
        'message' => 'Bahagia selalu!',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'ip'),
    ]);

    (new SyncRsvpToGoogleSheetJob($rsvp))->handle();

    Http::assertSent(function (Request $request): bool {
        return $request->url() === 'https://script.google.com/macros/s/demo/exec'
            && $request['invitation_slug'] === 'sheet-sync-test'
            && $request['guest_name'] === 'Dewi Lestari'
            && $request['attendance_status'] === 'hadir'
            && $request['pax_count'] === 2;
    });
});
