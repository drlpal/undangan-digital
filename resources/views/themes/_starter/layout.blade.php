@php
    $couple = is_array($invitation->couple_or_host) ? $invitation->couple_or_host : [];
    $options = is_array($invitation->theme_options) ? $invitation->theme_options : [];

    $rawAccent = is_string(data_get($options, 'accent_color')) ? trim((string) data_get($options, 'accent_color')) : '';
    $accentColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawAccent) === 1 ? $rawAccent : '#1f2937';

    $resolvedGuestName = $guestName
        ?? (isset($guest) && $guest !== null ? $guest->guest_name : 'Tamu Undangan');

    $resolvedGuestToken = $guestToken
        ?? (isset($guest) && $guest !== null ? $guest->token : null);

    $eventsList = isset($events)
        ? collect($events)
        : ($invitation->relationLoaded('events') ? $invitation->events : collect());

    $giftsList = isset($gifts)
        ? collect($gifts)
        : ($invitation->relationLoaded('gifts') ? $invitation->gifts : collect());

    $rsvpsList = isset($rsvps)
        ? collect($rsvps)
        : ($invitation->relationLoaded('rsvps') ? $invitation->rsvps : collect());

    $loveStory = is_array($couple['love_story'] ?? null) ? $couple['love_story'] : [];

    $themeCssPath = resource_path('views/themes/_starter/theme.css');
    $themeCss = is_file($themeCssPath) ? (string) file_get_contents($themeCssPath) : '';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <x-invitation.meta-og :invitation="$invitation" />

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            {!! $themeCss !!}
            :root {
                --theme-accent: {{ $accentColor }};
            }
        </style>

        @stack('theme-styles')
        @yield('head')
    </head>
    <body class="theme-starter">
        <x-invitation.preview-banner :invitation="$invitation" />

        <main class="theme-container">
            <x-invitation.cover :invitation="$invitation" :guest-name="$resolvedGuestName" />

            <section class="theme-section" id="couple">
                @if (filled($couple['opening_text'] ?? null))
                    <p>{{ $couple['opening_text'] }}</p>
                @endif

                <div class="theme-list">
                    @if (filled($couple['groom_fullname'] ?? null))
                        <article class="theme-card">
                            <h2>{{ $couple['groom_fullname'] }}</h2>
                            @if (filled($couple['groom_parents'] ?? null))
                                <p class="theme-muted">{{ $couple['groom_parents'] }}</p>
                            @endif
                        </article>
                    @endif

                    @if (filled($couple['bride_fullname'] ?? null))
                        <article class="theme-card">
                            <h2>{{ $couple['bride_fullname'] }}</h2>
                            @if (filled($couple['bride_parents'] ?? null))
                                <p class="theme-muted">{{ $couple['bride_parents'] }}</p>
                            @endif
                        </article>
                    @endif
                </div>
            </section>

            <x-invitation.countdown :events="$eventsList" />

            <x-invitation.event-card :invitation="$invitation" :events="$eventsList" />

            @if (count($loveStory) > 0)
                <section class="theme-section" id="love-story">
                    <h2>Cerita Kami</h2>
                    <ul class="theme-list">
                        @foreach ($loveStory as $item)
                            @if (is_array($item))
                                <li class="theme-card">
                                    @if (filled($item['year'] ?? null))
                                        <p class="theme-muted">{{ $item['year'] }}</p>
                                    @endif
                                    @if (filled($item['title'] ?? null))
                                        <h3>{{ $item['title'] }}</h3>
                                    @endif
                                    @if (filled($item['story'] ?? null))
                                        <p>{{ $item['story'] }}</p>
                                    @endif
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </section>
            @endif

            <x-invitation.gallery :invitation="$invitation" />

            <x-invitation.digital-gift :gifts="$giftsList" />

            <x-invitation.rsvp-form
                :invitation="$invitation"
                :rsvps="$rsvpsList"
                :guest-name="$resolvedGuestName"
                :guest="$guest ?? null"
                :guest-token="$resolvedGuestToken"
            />
        </main>

        <x-invitation.audio-player :invitation="$invitation" />

        <footer class="theme-footer">
            <div class="theme-container">
                <p class="theme-muted">{{ $invitation->title }}</p>
            </div>
        </footer>

        @stack('theme-scripts')
    </body>
</html>
