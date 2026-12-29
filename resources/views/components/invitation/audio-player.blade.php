@props(['invitation'])

@php
    $audioPath = data_get($invitation->media_assets, 'audio');
    $audioUrl = is_string($audioPath) && filled($audioPath)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($audioPath)
        : null;
@endphp

@if ($audioUrl)
    <div
        x-data="{
            isPlaying: false,
            play() {
                const audio = this.$refs.audio;
                if (! audio) return;
                const attempt = audio.play();
                if (attempt && typeof attempt.then === 'function') {
                    attempt.then(() => { this.isPlaying = true; }).catch(() => { this.isPlaying = false; });
                } else {
                    this.isPlaying = ! audio.paused;
                }
            },
            toggle() {
                const audio = this.$refs.audio;
                if (! audio) return;
                if (audio.paused) {
                    this.play();
                } else {
                    audio.pause();
                    this.isPlaying = false;
                }
            }
        }"
        x-on:play-audio.window="play()"
        class="fixed right-5 bottom-5 z-40"
    >
        <audio x-ref="audio" loop preload="none" class="hidden">
            <source src="{{ $audioUrl }}" type="audio/mpeg">
        </audio>

        <button
            type="button"
            x-on:click="toggle()"
            x-bind:aria-label="isPlaying ? 'Jeda musik latar' : 'Putar musik latar'"
            x-bind:aria-pressed="isPlaying ? 'true' : 'false'"
            class="theme-btn inline-flex min-h-11 min-w-11 items-center justify-center rounded-full shadow-sm"
        >
            <span x-show="isPlaying" x-text="'Pause'" class="text-xs font-medium"></span>
            <span x-show="! isPlaying" x-text="'Play'" class="text-xs font-medium"></span>
        </button>
    </div>
@endif
