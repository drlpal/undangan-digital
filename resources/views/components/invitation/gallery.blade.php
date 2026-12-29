@props(['invitation'])

@php
    $media = is_array($invitation->media_assets) ? $invitation->media_assets : [];

    $galleryUrls = collect(is_array($media['gallery'] ?? null) ? $media['gallery'] : [])
        ->filter(static fn (mixed $path): bool => is_string($path) && filled($path))
        ->map(static fn (string $path): string => \Illuminate\Support\Facades\Storage::disk('public')->url($path))
        ->values()
        ->all();

    $illustrationUrls = collect(is_array($media['illustrations'] ?? null) ? $media['illustrations'] : [])
        ->filter(static fn (mixed $path): bool => is_string($path) && filled($path))
        ->map(static fn (string $path): string => \Illuminate\Support\Facades\Storage::disk('public')->url($path))
        ->values()
        ->all();
@endphp

@if ($invitation->photo_mode && count($galleryUrls) > 0)
    <section
        id="gallery"
        x-data="{
            images: @js($galleryUrls),
            activeIndex: null,
            openLightbox(index) {
                this.activeIndex = index;
            },
            closeLightbox() {
                this.activeIndex = null;
            },
            next() {
                if (this.activeIndex === null) return;
                this.activeIndex = (this.activeIndex + 1) % this.images.length;
            },
            prev() {
                if (this.activeIndex === null) return;
                this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length;
            }
        }"
        x-on:keydown.escape.window="closeLightbox()"
        class="theme-section"
    >
        <h2>Galeri</h2>

        <div class="theme-gallery-grid">
            @foreach ($galleryUrls as $index => $imageUrl)
                <button
                    type="button"
                    x-on:click="openLightbox({{ $index }})"
                    class="min-h-11 overflow-hidden rounded-md p-0"
                >
                    <img
                        src="{{ $imageUrl }}"
                        alt="{{ $invitation->title }} - Foto {{ $index + 1 }}"
                        loading="lazy"
                        decoding="async"
                    >
                </button>
            @endforeach
        </div>

        <div
            x-show="activeIndex !== null"
            x-transition.opacity
            x-cloak
            role="dialog"
            aria-modal="true"
            x-on:click.self="closeLightbox()"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4"
        >
            <button
                type="button"
                x-on:click="closeLightbox()"
                aria-label="Tutup galeri"
                class="absolute top-4 right-4 inline-flex min-h-11 min-w-11 items-center justify-center rounded-full bg-white/90 text-sm font-semibold text-gray-900"
            >
                &times;
            </button>

            <div class="flex max-h-full max-w-2xl flex-col items-center gap-3">
                <img
                    x-bind:src="activeIndex !== null ? images[activeIndex] : ''"
                    alt="{{ $invitation->title }}"
                    class="max-h-[75vh] w-auto rounded-md object-contain"
                >

                <div class="flex gap-3" x-show="images.length > 1">
                    <button
                        type="button"
                        x-on:click="prev()"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md bg-white/90 px-4 text-sm font-medium text-gray-900"
                    >
                        Sebelumnya
                    </button>
                    <button
                        type="button"
                        x-on:click="next()"
                        class="inline-flex min-h-11 min-w-11 items-center justify-center rounded-md bg-white/90 px-4 text-sm font-medium text-gray-900"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </section>
@elseif (! $invitation->photo_mode && count($illustrationUrls) > 0)
    <section id="illustrations" class="theme-section">
        <div class="grid grid-cols-2 gap-3">
            @foreach ($illustrationUrls as $index => $illustrationUrl)
                <img
                    src="{{ $illustrationUrl }}"
                    alt="{{ $invitation->title }} - Ilustrasi {{ $index + 1 }}"
                    loading="lazy"
                    decoding="async"
                    class="block h-auto w-full rounded-md"
                >
            @endforeach
        </div>
    </section>
@endif
