@props([
    'invitation',
    'guestName' => 'Tamu Undangan',
])

@php
    $couple = is_array($invitation->couple_or_host) ? $invitation->couple_or_host : [];
    $groomNickname = is_string($couple['groom_nickname'] ?? null) ? $couple['groom_nickname'] : '';
    $brideNickname = is_string($couple['bride_nickname'] ?? null) ? $couple['bride_nickname'] : '';
    $displayGuestName = is_string($guestName) && filled(trim($guestName)) ? trim($guestName) : 'Tamu Undangan';
@endphp

<section
    id="cover"
    x-data="{
        isOpen: false,
        init() {
            document.body.classList.add('overflow-hidden');
        },
        open() {
            this.isOpen = true;
            document.body.classList.remove('overflow-hidden');
            this.$dispatch('play-audio');
        }
    }"
    class="theme-section"
>
    <div
        x-show="! isOpen"
        x-transition.opacity.duration.300ms
        class="fixed inset-0 z-40 flex items-center justify-center bg-white/95 px-6 py-10 text-center"
    >
        <div class="mx-auto flex w-full max-w-md flex-col items-center gap-4">
            <p class="theme-muted text-xs tracking-widest uppercase">Undangan Digital</p>

            <h1 class="text-2xl font-semibold">{{ $invitation->title }}</h1>

            @if (filled($groomNickname) || filled($brideNickname))
                <p class="text-lg">
                    {{ $groomNickname }}
                    @if (filled($groomNickname) && filled($brideNickname))
                        &amp;
                    @endif
                    {{ $brideNickname }}
                </p>
            @endif

            <div class="theme-card w-full">
                <p class="theme-muted text-sm">Kepada Yth. {{ $displayGuestName }}</p>
            </div>

            <button
                type="button"
                x-on:click="open()"
                class="theme-btn inline-flex min-h-11 min-w-11 items-center justify-center px-6"
            >
                Buka Undangan
            </button>
        </div>
    </div>

    <div class="flex flex-col gap-2 text-center">
        <p class="theme-muted">Undangan Digital</p>
        <h2>{{ $invitation->title }}</h2>

        @if (filled($groomNickname) || filled($brideNickname))
            <p>
                {{ $groomNickname }}
                @if (filled($groomNickname) && filled($brideNickname))
                    &amp;
                @endif
                {{ $brideNickname }}
            </p>
        @endif

        <p class="theme-muted">Kepada Yth. {{ $displayGuestName }}</p>
    </div>
</section>
