@props([
    'invitation',
    'events' => collect(),
])

@php
    $eventsList = collect($events);

    $isSafeHttpUrl = static function (mixed $url): bool {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    };

    $mapTimezone = static function (?string $tz): string {
        return match (strtoupper(trim((string) $tz))) {
            'WIB' => 'Asia/Jakarta',
            'WIT' => 'Asia/Jayapura',
            default => 'Asia/Makassar',
        };
    };
@endphp

@if ($eventsList->isNotEmpty())
    <section class="theme-section" id="events">
        <h2>Jadwal Acara</h2>

        <ul class="theme-list">
            @foreach ($eventsList as $event)
                @php
                    $ianaTimezone = $mapTimezone($event->timezone);
                    $googleCalendarUrl = null;
                    $icsUrl = null;

                    if ($event->start_datetime) {
                        $startUtc = \Carbon\Carbon::parse($event->start_datetime->format('Y-m-d H:i:s'), $ianaTimezone)->utc();
                        $endUtc = $event->end_datetime
                            ? \Carbon\Carbon::parse($event->end_datetime->format('Y-m-d H:i:s'), $ianaTimezone)->utc()
                            : $startUtc->copy()->addHours(2);

                        $googleCalendarUrl = 'https://calendar.google.com/calendar/render?'.http_build_query([
                            'action' => 'TEMPLATE',
                            'text' => "{$invitation->title} - {$event->event_name}",
                            'dates' => $startUtc->format('Ymd\THis\Z').'/'.$endUtc->format('Ymd\THis\Z'),
                            'details' => trim("{$invitation->title}\n{$event->event_name}"),
                            'location' => trim("{$event->venue_name}, {$event->address}", ', '),
                        ]);
                    }

                    if ($event->getKey() !== null && filled($invitation->slug)) {
                        $icsUrl = route('invitations.events.ics', [
                            'slug' => $invitation->slug,
                            'event' => $event->getKey(),
                        ]);
                    }
                @endphp

                <li class="theme-card flex flex-col gap-2">
                    <h3>{{ $event->event_name }}</h3>

                    @if ($event->start_datetime)
                        <p>
                            {{ $event->start_datetime->format('d M Y, H:i') }}
                            &ndash;
                            {{ $event->end_datetime ? $event->end_datetime->format('H:i') : 'Selesai' }}
                            {{ $event->timezone }}
                        </p>
                    @endif

                    @if (filled($event->venue_name))
                        <p>{{ $event->venue_name }}</p>
                    @endif

                    @if (filled($event->address))
                        <p class="theme-muted">{{ $event->address }}</p>
                    @endif

                    <div class="flex flex-wrap gap-2">
                        @if ($isSafeHttpUrl($event->maps_url))
                            <a
                                href="{{ $event->maps_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="theme-btn inline-flex min-h-11 items-center justify-center"
                            >
                                Lihat Lokasi
                            </a>
                        @endif

                        @if ($googleCalendarUrl)
                            <a
                                href="{{ $googleCalendarUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="theme-btn inline-flex min-h-11 items-center justify-center"
                            >
                                Google Calendar
                            </a>
                        @endif

                        @if ($icsUrl)
                            <a
                                href="{{ $icsUrl }}"
                                class="theme-btn inline-flex min-h-11 items-center justify-center"
                            >
                                Unduh .ics
                            </a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </section>
@endif
