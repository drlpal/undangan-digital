<?php

use App\Filament\Resources\Invitations\Pages\EditInvitation;
use App\Filament\Resources\Invitations\RelationManagers\EventsRelationManager;
use App\Filament\Resources\Invitations\RelationManagers\GiftsRelationManager;
use App\Filament\Resources\Invitations\RelationManagers\GuestsRelationManager;
use App\Filament\Resources\Invitations\RelationManagers\RsvpsRelationManager;
use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationGift;
use App\Models\InvitationGuest;
use App\Models\Rsvp;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('renders each relation manager tab on the edit invitation page', function (string $tabIndex, string $relationManagerClass) {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create();

    $this->actingAs($admin)
        ->get("/admin/invitations/{$invitation->getKey()}/edit?relation={$tabIndex}")
        ->assertOk()
        ->assertSeeLivewire($relationManagerClass);
})->with([
    'events' => ['0', EventsRelationManager::class],
    'gifts' => ['1', GiftsRelationManager::class],
    'guests' => ['2', GuestsRelationManager::class],
    'rsvps' => ['3', RsvpsRelationManager::class],
]);

it('creates, lists in sort order, and deletes events in EventsRelationManager', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create();

    $resepsi = $invitation->events()->create([
        'session_key' => 'resepsi',
        'event_name' => 'Resepsi',
        'start_datetime' => '2027-02-14 11:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Gedung Serba Guna',
        'address' => 'Jl. Wolter Monginsidi',
        'maps_url' => 'https://maps.google.com/?q=Gedung',
        'sort_order' => 2,
    ]);

    Livewire::actingAs($admin)
        ->test(EventsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'event_name' => 'Akad Nikah',
            'session_key' => 'akad',
            'start_datetime' => '2027-02-14 08:00:00',
            'end_datetime' => '2027-02-14 10:00:00',
            'timezone' => 'WITA',
            'sort_order' => 1,
            'venue_name' => 'Masjid Agung',
            'address' => 'Jl. KH. Ahmad Muksin',
            'maps_url' => 'https://maps.google.com/?q=Masjid',
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $akad = InvitationEvent::where('session_key', 'akad')->firstOrFail();

    Livewire::actingAs($admin)
        ->test(EventsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->assertCanSeeTableRecords([$akad, $resepsi], inOrder: true)
        ->callAction(TestAction::make('delete')->table($resepsi))
        ->assertNotified();

    $this->assertModelMissing($resepsi);
    $this->assertModelExists($akad);
});

it('creates a gift and converts uploaded qris image to webp via ImageOptimizerService', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['slug' => 'rizky-nadya']);
    $qrisUpload = UploadedFile::fake()->image('qris-bca.png', 1400, 1400);

    Livewire::actingAs($admin)
        ->test(GiftsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'provider_name' => 'BCA',
            'account_number' => '1234567890',
            'account_holder' => 'Rizky Pratama',
            'qris_image_path' => $qrisUpload,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $gift = InvitationGift::where('invitation_id', $invitation->id)->firstOrFail();
    $qrisPath = $gift->qris_image_path;

    Storage::disk('public')->assertExists($qrisPath);
    $contents = Storage::disk('public')->get($qrisPath);
    $info = getimagesizefromstring($contents);

    expect($qrisPath)->toStartWith('invitations/rizky-nadya/qris/')->toEndWith('.webp');
    expect($info['mime'])->toBe('image/webp');
    expect($info[0])->toBeLessThanOrEqual(1080);
    expect(strlen($contents))->toBeLessThan(200 * 1024);
});

it('creates a guest with auto-generated 24-character token and allowed sessions', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create();
    $invitation->events()->create([
        'session_key' => 'akad',
        'event_name' => 'Akad Nikah',
        'start_datetime' => '2027-02-14 08:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Masjid Agung',
        'address' => 'Jl. KH. Ahmad Muksin',
        'maps_url' => 'https://maps.google.com/?q=Masjid',
        'sort_order' => 1,
    ]);

    Livewire::actingAs($admin)
        ->test(GuestsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->assertOk()
        ->callAction(TestAction::make(CreateAction::class)->table(), [
            'guest_name' => 'Bapak Andi Wijaya',
            'max_pax' => 4,
            'allowed_sessions' => ['akad'],
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $guest = InvitationGuest::where('invitation_id', $invitation->id)->firstOrFail();

    expect($guest->guest_name)->toBe('Bapak Andi Wijaya');
    expect($guest->max_pax)->toBe(4);
    expect($guest->allowed_sessions)->toBe(['akad']);
    expect(strlen($guest->token))->toBe(24);
});

it('bulk imports guests skipping blank lines and case-insensitive duplicates', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create();
    $invitation->events()->create([
        'session_key' => 'resepsi',
        'event_name' => 'Resepsi',
        'start_datetime' => '2027-02-14 11:00:00',
        'timezone' => 'WITA',
        'venue_name' => 'Gedung Serba Guna',
        'address' => 'Jl. Wolter Monginsidi',
        'maps_url' => 'https://maps.google.com/?q=Gedung',
        'sort_order' => 1,
    ]);
    $invitation->guests()->create([
        'guest_name' => 'Budi Santoso',
        'max_pax' => 2,
    ]);

    Livewire::actingAs($admin)
        ->test(GuestsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->callAction(TestAction::make('bulkImportGuests')->table(), [
            'names' => "budi santoso\n\nDimas Saputra\nRina Kartika\ndimAs saputra\n   \n",
            'max_pax' => 3,
            'allowed_sessions' => ['resepsi'],
            'skip_duplicates' => true,
        ])
        ->assertHasNoFormErrors()
        ->assertNotified();

    $guests = $invitation->guests()->orderBy('guest_name')->get();

    expect($guests)->toHaveCount(3);
    expect($guests->pluck('guest_name')->all())->toBe([
        'Budi Santoso',
        'Dimas Saputra',
        'Rina Kartika',
    ]);

    $imported = $guests->where('guest_name', 'Dimas Saputra')->firstOrFail();
    expect($imported->max_pax)->toBe(3);
    expect($imported->allowed_sessions)->toBe(['resepsi']);
    expect($guests->pluck('token')->unique())->toHaveCount(3);
});

it('filters rsvps by attendance status, toggles visibility inline, and exports xlsx safely', function () {
    $admin = User::factory()->admin()->create();
    $invitation = Invitation::factory()->create(['slug' => 'demo-export']);

    $hadir = $invitation->rsvps()->create([
        'guest_name' => 'Fajar Nugroho',
        'attendance_status' => 'hadir',
        'pax_count' => 2,
        'session_label' => 'Resepsi',
        'message' => '=SUM(A1:A2) Selamat berbahagia!',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'ip-1'),
    ]);

    $tidakHadir = $invitation->rsvps()->create([
        'guest_name' => 'Siti Aminah',
        'attendance_status' => 'tidak_hadir',
        'pax_count' => 0,
        'session_label' => 'Resepsi',
        'message' => 'Maaf tidak bisa hadir.',
        'is_visible' => true,
        'ip_hash' => hash('sha256', 'ip-2'),
    ]);

    $component = Livewire::actingAs($admin)
        ->test(RsvpsRelationManager::class, [
            'ownerRecord' => $invitation,
            'pageClass' => EditInvitation::class,
        ])
        ->assertOk()
        ->assertCanSeeTableRecords([$hadir, $tidakHadir])
        ->filterTable('attendance_status', 'hadir')
        ->assertCanSeeTableRecords([$hadir])
        ->assertCanNotSeeTableRecords([$tidakHadir])
        ->call('updateTableColumnState', 'is_visible', (string) $hadir->getKey(), false)
        ->callAction(TestAction::make('exportRsvps')->table());

    $component->assertFileDownloaded();
    expect($hadir->fresh()->is_visible)->toBeFalse();
    expect(Rsvp::find($tidakHadir->id)->is_visible)->toBeTrue();
});
