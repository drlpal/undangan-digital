<?php

use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

it('renders client rsvp portal with noindex header, accurate catering pax summary, and status filtering', function () {
    $invitation = Invitation::factory()->published()->create([
        'slug' => 'portal-summary',
        'title' => 'Pernikahan Rina & Dimas',
    ]);

    $invitation->rsvps()->createMany([
        [
            'guest_name' => 'Tamu Hadir Satu',
            'attendance_status' => 'hadir',
            'pax_count' => 2,
            'session_label' => 'Resepsi',
            'message' => 'Selamat menempuh hidup baru!',
            'is_visible' => true,
            'ip_hash' => hash('sha256', '1'),
        ],
        [
            'guest_name' => 'Tamu Hadir Dua',
            'attendance_status' => 'hadir',
            'pax_count' => 3,
            'session_label' => 'Akad',
            'message' => 'Semoga samawa.',
            'is_visible' => true,
            'ip_hash' => hash('sha256', '2'),
        ],
        [
            'guest_name' => 'Tamu Berhalangan',
            'attendance_status' => 'tidak_hadir',
            'pax_count' => 4,
            'session_label' => null,
            'message' => 'Maaf belum bisa hadir.',
            'is_visible' => true,
            'ip_hash' => hash('sha256', '3'),
        ],
        [
            'guest_name' => 'Tamu Ragu',
            'attendance_status' => 'ragu',
            'pax_count' => 2,
            'session_label' => null,
            'message' => 'Masih menyesuaikan jadwal.',
            'is_visible' => false,
            'ip_hash' => hash('sha256', '4'),
        ],
    ]);

    $response = $this->get("/klien/rsvp/{$invitation->client_dashboard_token}");

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertViewHas('summary', [
            'total_respondents' => 4,
            'total_attending_pax' => 5,
            'attending_count' => 2,
            'not_attending_count' => 1,
            'unsure_count' => 1,
        ])
        ->assertSee('Tamu Hadir Satu')
        ->assertSee('Tamu Berhalangan')
        ->assertSee('Tamu Ragu')
        ->assertSee('Disembunyikan');

    $filtered = $this->get("/klien/rsvp/{$invitation->client_dashboard_token}?status=hadir");

    $filtered->assertOk()
        ->assertViewHas('summary', [
            'total_respondents' => 4,
            'total_attending_pax' => 5,
            'attending_count' => 2,
            'not_attending_count' => 1,
            'unsure_count' => 1,
        ])
        ->assertSee('Tamu Hadir Satu')
        ->assertSee('Tamu Hadir Dua')
        ->assertDontSee('Tamu Berhalangan')
        ->assertDontSee('Tamu Ragu');
});

it('returns 404 for an invalid client dashboard token', function () {
    $this->get('/klien/rsvp/token-palsu-tidak-ada')
        ->assertNotFound();
});

it('toggles rsvp visibility via token-scoped post, enforces csrf, and blocks cross-invitation idor', function () {
    $invitation = Invitation::factory()->published()->create(['slug' => 'owner-portal']);
    $otherInvitation = Invitation::factory()->published()->create(['slug' => 'other-portal']);

    $rsvp = $invitation->rsvps()->create([
        'guest_name' => 'Ucapan Moderasi',
        'attendance_status' => 'hadir',
        'pax_count' => 1,
        'message' => 'Mohon dirapikan.',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'owner'),
    ]);

    $otherRsvp = $otherInvitation->rsvps()->create([
        'guest_name' => 'Ucapan Klien Lain',
        'attendance_status' => 'hadir',
        'pax_count' => 1,
        'message' => 'Milik undangan lain.',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'other'),
    ]);

    $this->post("/klien/rsvp/{$invitation->client_dashboard_token}/rsvps/{$rsvp->id}/toggle-visibility")
        ->assertRedirect(route('client.rsvp', ['client_dashboard_token' => $invitation->client_dashboard_token]));

    expect(Rsvp::findOrFail($rsvp->id)->is_visible)->toBeFalse();

    $this->postJson("/klien/rsvp/{$invitation->client_dashboard_token}/rsvps/{$rsvp->id}/toggle-visibility")
        ->assertOk()
        ->assertJsonPath('id', $rsvp->id)
        ->assertJsonPath('is_visible', true);

    expect(Rsvp::findOrFail($rsvp->id)->is_visible)->toBeTrue();

    $this->post("/klien/rsvp/{$invitation->client_dashboard_token}/rsvps/{$otherRsvp->id}/toggle-visibility")
        ->assertNotFound();

    expect(Rsvp::findOrFail($otherRsvp->id)->is_visible)->toBeTrue();

    $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    });

    $this->post("/klien/rsvp/{$invitation->client_dashboard_token}/rsvps/{$rsvp->id}/toggle-visibility")
        ->assertStatus(419);
});

it('exports rsvps as valid xlsx and formula-safe csv, including empty datasets', function () {
    $invitation = Invitation::factory()->published()->create(['slug' => 'export-portal']);
    $emptyInvitation = Invitation::factory()->published()->create(['slug' => 'export-empty']);

    $invitation->rsvps()->create([
        'guest_name' => '=SUM(1,1)',
        'attendance_status' => 'hadir',
        'pax_count' => 2,
        'session_label' => 'Resepsi',
        'message' => '+cmd|test',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'export'),
    ]);

    $xlsxResponse = $this->get("/klien/rsvp/{$invitation->client_dashboard_token}/export?format=xlsx");
    $xlsxResponse->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $xlsxContent = $xlsxResponse->streamedContent();
    expect(substr($xlsxContent, 0, 2))->toBe('PK');

    $csvResponse = $this->get("/klien/rsvp/{$invitation->client_dashboard_token}/export?format=csv");
    $csvResponse->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    $csvContent = $csvResponse->streamedContent();
    expect($csvContent)
        ->toContain('Nama Tamu')
        ->toContain("'=SUM(1,1)")
        ->toContain("'+cmd|test")
        ->toContain('Hadir');

    $emptyXlsxResponse = $this->get("/klien/rsvp/{$emptyInvitation->client_dashboard_token}/export?format=xlsx");
    $emptyXlsxResponse->assertOk();
    expect(substr($emptyXlsxResponse->streamedContent(), 0, 2))->toBe('PK');
});
