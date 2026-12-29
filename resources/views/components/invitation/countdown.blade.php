@props([
    'events' => collect(),
    'targetDatetime' => null,
    'timezone' => null,
])

@php
    $firstEvent = collect($events)->first();
    $resolvedDatetime = $targetDatetime ?? $firstEvent?->start_datetime;
    $resolvedTimezone = $timezone ?? $firstEvent?->timezone ?? 'WITA';

    $ianaTimezone = match (strtoupper(trim((string) $resolvedTimezone))) {
        'WIB' => 'Asia/Jakarta',
        'WIT' => 'Asia/Jayapura',
        default => 'Asia/Makassar',
    };

    $targetIso = null;

    if ($resolvedDatetime instanceof \Carbon\CarbonInterface) {
        $targetIso = \Carbon\Carbon::parse($resolvedDatetime->format('Y-m-d H:i:s'), $ianaTimezone)->toIso8601String();
    } elseif (is_string($resolvedDatetime) && filled($resolvedDatetime)) {
        $targetIso = \Carbon\Carbon::parse($resolvedDatetime, $ianaTimezone)->toIso8601String();
    }
@endphp

@if ($targetIso)
    <section
        id="countdown"
        x-data="{
            targetMs: Date.parse(@js($targetIso)),
            days: '00',
            hours: '00',
            minutes: '00',
            seconds: '00',
            timerId: null,
            init() {
                this.tick();
                this.timerId = setInterval(() => this.tick(), 1000);
            },
            tick() {
                const diff = Math.max(0, this.targetMs - Date.now());
                const totalSeconds = Math.floor(diff / 1000);
                this.days = String(Math.floor(totalSeconds / 86400)).padStart(2, '0');
                this.hours = String(Math.floor((totalSeconds % 86400) / 3600)).padStart(2, '0');
                this.minutes = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
                this.seconds = String(totalSeconds % 60).padStart(2, '0');
            },
            destroy() {
                if (this.timerId) {
                    clearInterval(this.timerId);
                }
            }
        }"
        class="theme-section"
    >
        <div class="grid grid-cols-4 gap-3 text-center">
            <div class="theme-card">
                <p class="text-xl font-semibold" x-text="days">00</p>
                <p class="theme-muted text-xs">Hari</p>
            </div>
            <div class="theme-card">
                <p class="text-xl font-semibold" x-text="hours">00</p>
                <p class="theme-muted text-xs">Jam</p>
            </div>
            <div class="theme-card">
                <p class="text-xl font-semibold" x-text="minutes">00</p>
                <p class="theme-muted text-xs">Menit</p>
            </div>
            <div class="theme-card">
                <p class="text-xl font-semibold" x-text="seconds">00</p>
                <p class="theme-muted text-xs">Detik</p>
            </div>
        </div>
    </section>
@endif
