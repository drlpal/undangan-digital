<?php

use App\Http\Controllers\InvitationController;
use App\Http\Controllers\RsvpController;
use App\Models\Invitation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request, InvitationController $controller) {
    $customInvitation = $request->attributes->get('invitation');

    if ($customInvitation instanceof Invitation) {
        return $controller->showFromCustomDomain($request, $customInvitation);
    }

    if ($request->attributes->get('custom_domain_not_found') === true) {
        abort(404);
    }

    return view('welcome');
})->middleware('custom.domain')->name('home');

Route::middleware('noindex')->group(function () {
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
