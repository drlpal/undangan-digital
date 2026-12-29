<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\LinkGeneratorController;
use App\Http\Controllers\RsvpController;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (
    Request $request,
    InvitationController $invitationController,
    CatalogController $catalogController,
) {
    $customInvitation = $request->attributes->get('invitation');

    if ($customInvitation instanceof Invitation) {
        return $invitationController->showFromCustomDomain($request, $customInvitation);
    }

    if ($request->attributes->get('custom_domain_not_found') === true) {
        abort(404);
    }

    return $catalogController->index();
})->middleware('custom.domain')->name('home');

Route::middleware('noindex')->group(function () {
    Route::get('/tools/generator/{slug}', [LinkGeneratorController::class, 'show'])
        ->name('tools.generator');

    Route::get('/klien/rsvp/{client_dashboard_token}', [ClientPortalController::class, 'show'])
        ->name('client.rsvp');

    Route::post('/klien/rsvp/{client_dashboard_token}/rsvps/{rsvp}/toggle-visibility', [ClientPortalController::class, 'toggleVisibility'])
        ->whereNumber('rsvp')
        ->name('client.rsvp.toggle-visibility');

    Route::get('/klien/rsvp/{client_dashboard_token}/export', [ClientPortalController::class, 'export'])
        ->name('client.rsvp.export');

    Route::get('/api/invitations/{slug}/rsvp', [RsvpController::class, 'index'])
        ->name('api.invitations.rsvp.index');

    Route::post('/api/invitations/{slug}/rsvp', [RsvpController::class, 'store'])
        ->middleware('throttle:5,10')
        ->name('api.invitations.rsvp.store');

    Route::get('/{slug}/events/{event}/ics', [InvitationController::class, 'downloadIcs'])
        ->whereNumber('event')
        ->name('invitations.events.ics');

    Route::get('/{slug}', [InvitationController::class, 'show'])
        ->where('slug', '^(?!(?:admin|api|tools|klien|livewire|filament|storage|build|up|_boost)(?:/|$))[a-zA-Z0-9_-]+$')
        ->name('invitations.show');
});
