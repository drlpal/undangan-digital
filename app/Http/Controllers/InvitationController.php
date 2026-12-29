<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use App\Models\InvitationGuest;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

class InvitationController extends Controller
{
    public function show(Request $request, string $slug): Response
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->firstOrFail();

        return $this->renderInvitation($request, $invitation);
    }

    public function showFromCustomDomain(Request $request, Invitation $invitation): Response
    {
        $response = $this->renderInvitation($request, $invitation);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }

    public function downloadIcs(string $slug, int $eventId): Response
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->firstOrFail();

        /** @var InvitationEvent $event */
        $event = $invitation->events()->findOrFail($eventId);

        $ianaTimezone = $this->mapTimezone($event->timezone);
        $startUtc = Carbon::parse($event->start_datetime->format('Y-m-d H:i:s'), $ianaTimezone)->utc();
        $endUtc = $event->end_datetime !== null
            ? Carbon::parse($event->end_datetime->format('Y-m-d H:i:s'), $ianaTimezone)->utc()
            : $startUtc->copy()->addHours(2);

        $summary = $this->escapeIcsText("{$invitation->title} - {$event->event_name}");
        $location = $this->escapeIcsText(trim("{$event->venue_name}, {$event->address}", ', '));
        $descriptionParts = array_filter([
            $invitation->title,
            $event->event_name,
            filled($event->maps_url) ? "Maps: {$event->maps_url}" : null,
        ]);
        $description = $this->escapeIcsText(implode("\n", $descriptionParts));
        $uid = "event-{$event->id}-{$invitation->slug}@".(config('app.main_domain') ?: 'localhost');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Studio Undangan Digital//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$uid}",
            'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
            'DTSTART:'.$startUtc->format('Ymd\THis\Z'),
            'DTEND:'.$endUtc->format('Ymd\THis\Z'),
            "SUMMARY:{$summary}",
            "LOCATION:{$location}",
            "DESCRIPTION:{$description}",
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        $fileName = Str::slug("{$invitation->slug}-{$event->session_key}").'.ics';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ]);
    }

    private function renderInvitation(Request $request, Invitation $invitation): Response
    {
        $guest = null;
        $guestToken = null;

        if ($invitation->guest_lock_enabled) {
            $providedToken = trim((string) $request->query('k', ''));

            if ($providedToken !== '') {
                $guest = $invitation->guests()
                    ->where('token', $providedToken)
                    ->first();
            }

            if ($guest === null) {
                return response()->view('components.invitation.locked-screen', [
                    'invitation' => $invitation,
                ], 403);
            }

            $guestToken = $guest->token;
        }

        $invitation->load([
            'events' => fn (HasMany $query) => $query->orderBy('sort_order'),
            'gifts',
            'rsvps' => fn (HasMany $query) => $query->where('is_visible', true)->latest(),
        ]);

        $guestName = $guest !== null
            ? $guest->guest_name
            : $this->sanitizeGuestName((string) $request->query('to', ''));

        $events = $this->filterEvents($invitation->events, $guest, (string) $request->query('sesi', ''));

        $viewName = $this->resolveThemeView((string) $invitation->theme_id);

        return response()->view($viewName, [
            'invitation' => $invitation,
            'guest' => $guest,
            'guestName' => $guestName,
            'guestToken' => $guestToken,
            'events' => $events,
            'gifts' => $invitation->gifts,
            'rsvps' => $invitation->rsvps,
        ]);
    }

    private function sanitizeGuestName(string $rawName): string
    {
        $withoutBlocks = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $rawName) ?? '';
        $sanitized = trim((string) preg_replace('/\s+/', ' ', strip_tags($withoutBlocks)));
        $sanitized = Str::limit($sanitized, 100, '');

        return $sanitized !== '' ? $sanitized : 'Tamu Undangan';
    }

    /**
     * @param  Collection<int, InvitationEvent>  $events
     * @return Collection<int, InvitationEvent>
     */
    private function filterEvents(Collection $events, ?InvitationGuest $guest, string $sessionQuery): Collection
    {
        if ($guest !== null && is_array($guest->allowed_sessions) && $guest->allowed_sessions !== []) {
            $allowed = array_map(
                static fn (mixed $key): string => strtolower(trim((string) $key)),
                $guest->allowed_sessions,
            );

            return $events
                ->filter(fn (InvitationEvent $event): bool => in_array(strtolower($event->session_key), $allowed, true))
                ->values();
        }

        $trimmedQuery = trim($sessionQuery);

        if ($trimmedQuery === '') {
            return $events->values();
        }

        $requestedSessions = array_values(array_filter(array_map(
            static fn (string $key): string => strtolower(trim($key)),
            explode(',', $trimmedQuery),
        )));

        if ($requestedSessions === []) {
            return $events->values();
        }

        return $events
            ->filter(fn (InvitationEvent $event): bool => in_array(strtolower($event->session_key), $requestedSessions, true))
            ->values();
    }

    private function resolveThemeView(string $themeId): string
    {
        if (preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_-]*$/', $themeId) === 1) {
            $candidate = "themes.{$themeId}.layout";

            if (View::exists($candidate)) {
                return $candidate;
            }
        }

        return 'themes._starter.layout';
    }

    private function mapTimezone(?string $timezone): string
    {
        return match (strtoupper(trim((string) $timezone))) {
            'WIB' => 'Asia/Jakarta',
            'WIT' => 'Asia/Jayapura',
            default => 'Asia/Makassar',
        };
    }

    private function escapeIcsText(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value,
        );
    }
}
