<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }} — Katalog Undangan Digital Semi-Custom</title>
        <meta name="description" content="Katalog undangan digital semi-custom ringan, cepat dibuka di WhatsApp, dengan pilihan tema modern, adat Nusantara, dan dukungan mode tanpa foto.">

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif

        <style>
            [x-cloak] {
                display: none !important;
            }
        </style>
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        <header class="sticky top-0 z-30 border-b border-stone-200 bg-white/95 backdrop-blur-xs">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
                <a href="{{ route('home') }}" class="text-base font-semibold tracking-tight text-stone-900">
                    {{ config('app.name') }}
                </a>

                <nav class="hidden items-center gap-6 text-sm font-medium text-stone-600 md:flex">
                    <a href="#katalog" class="transition hover:text-stone-900">Katalog Tema</a>
                    <a href="#paket" class="transition hover:text-stone-900">Paket Harga</a>
                    <a href="#addon" class="transition hover:text-stone-900">Add-On</a>
                </nav>

                <a
                    href="{{ $whatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800"
                >
                    Konsultasi WhatsApp
                </a>
            </div>
        </header>

        <main class="flex flex-col gap-16 pb-20">
            <section class="border-b border-stone-200 bg-white">
                <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-14 sm:px-6 lg:py-20">
                    <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold tracking-wide text-amber-900 uppercase">
                        Studio Undangan Digital Semi-Custom 2027
                    </span>
                    <div class="flex max-w-3xl flex-col gap-4">
                        <h1 class="text-3xl font-bold tracking-tight text-stone-900 sm:text-5xl">
                            Undangan Digital Elegan, Ringan, dan Siap Dibagikan di WhatsApp
                        </h1>
                        <p class="text-base leading-relaxed text-stone-600 sm:text-lg">
                            Layanan terima beres dengan arsitektur modern yang cepat di ponsel tamu, dilengkapi personalisasi nama tamu, RSVP real-time, amplop digital, Link Generator, dan opsi mode tanpa foto.
                        </p>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <a
                            href="#katalog"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-stone-900 px-6 text-sm font-semibold text-white transition hover:bg-stone-800"
                        >
                            Jelajahi Katalog Tema
                        </a>
                        <a
                            href="{{ $whatsappUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-stone-300 bg-white px-6 text-sm font-semibold text-stone-900 transition hover:bg-stone-100"
                        >
                            Konsultasi via WhatsApp Business
                        </a>
                    </div>
                </div>
            </section>

            <section
                id="katalog"
                x-data="{ activeCategory: 'all' }"
                class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 sm:px-6"
            >
                <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                    <div class="flex flex-col gap-1.5">
                        <h2 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                            Katalog Tema Live
                        </h2>
                        <p class="text-sm text-stone-600 sm:text-base">
                            Seluruh tema dibaca dinamis dari pustaka studio dan siap diuji langsung di ponsel Anda.
                        </p>
                    </div>

                    @if (count($categories) > 1)
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                x-on:click="activeCategory = 'all'"
                                :class="activeCategory === 'all' ? 'bg-stone-900 text-white' : 'border border-stone-300 bg-white text-stone-700 hover:bg-stone-100'"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-medium transition"
                            >
                                Semua
                            </button>
                            @foreach ($categories as $category)
                                <button
                                    type="button"
                                    x-on:click="activeCategory = @js($category['slug'])"
                                    :class="activeCategory === @js($category['slug']) ? 'bg-stone-900 text-white' : 'border border-stone-300 bg-white text-stone-700 hover:bg-stone-100'"
                                    class="inline-flex min-h-11 items-center justify-center rounded-xl px-4 text-sm font-medium transition"
                                >
                                    {{ $category['label'] }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if ($themes->isEmpty())
                    <div class="rounded-2xl border border-dashed border-stone-300 bg-white p-10 text-center text-sm text-stone-600">
                        Belum ada tema aktif yang ditampilkan di katalog saat ini. Silakan hubungi kami via WhatsApp untuk melihat koleksi terbaru.
                    </div>
                @else
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($themes as $theme)
                            <article
                                x-show="activeCategory === 'all' || activeCategory === @js($theme['category'])"
                                class="flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-xs transition hover:border-stone-300"
                            >
                                <div class="relative aspect-[4/3] w-full overflow-hidden bg-stone-100">
                                    @if ($theme['thumbnail_url'] !== null)
                                        <img
                                            src="{{ $theme['thumbnail_url'] }}"
                                            alt="Pratinjau tema {{ $theme['display_name'] }}"
                                            loading="lazy"
                                            decoding="async"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-stone-200/70 px-6 text-center">
                                            <span class="text-xs font-semibold tracking-wider text-stone-600 uppercase">
                                                {{ $theme['category_label'] }}
                                            </span>
                                            <span class="text-lg font-semibold text-stone-800">
                                                {{ $theme['display_name'] }}
                                            </span>
                                        </div>
                                    @endif

                                    @if ($theme['supports_no_photo'])
                                        <span class="absolute top-3 left-3 inline-flex items-center rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-stone-900 shadow-xs">
                                            Tersedia Tanpa Foto
                                        </span>
                                    @endif
                                </div>

                                <div class="flex grow flex-col gap-4 p-5">
                                    <div class="flex flex-col gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-700">
                                                {{ $theme['category_label'] }}
                                            </span>
                                            <span class="text-xs text-stone-500">v{{ $theme['version'] }}</span>
                                        </div>
                                        <h3 class="text-lg font-semibold text-stone-900">
                                            {{ $theme['display_name'] }}
                                        </h3>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach ($theme['package_labels'] as $packageLabel)
                                                <span class="inline-flex items-center rounded-md border border-stone-200 px-2 py-0.5 text-[11px] font-medium text-stone-600">
                                                    {{ $packageLabel }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </div>

                                    <div class="mt-auto pt-1">
                                        <a
                                            href="{{ $theme['demo_url'] }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-stone-900 px-4 text-sm font-semibold text-white transition hover:bg-stone-800"
                                        >
                                            Lihat Demo Live
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section id="paket" class="mx-auto flex w-full max-w-6xl flex-col gap-8 px-4 sm:px-6">
                <div class="flex flex-col gap-1.5">
                    <h2 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                        Perbandingan Paket
                    </h2>
                    <p class="text-sm text-stone-600 sm:text-base">
                        Pilih paket sesuai kebutuhan acara Anda. Seluruh paket sudah termasuk Link Generator dan Portal RSVP Klien.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    @foreach ($packages as $package)
                        <article class="flex flex-col gap-5 rounded-2xl border p-6 shadow-xs {{ $package['highlighted'] ? 'border-stone-900 bg-stone-900 text-white' : 'border-stone-200 bg-white text-stone-900' }}">
                            <div class="flex flex-col gap-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-xl font-bold">{{ $package['name'] }}</h3>
                                    @if ($package['highlighted'])
                                        <span class="inline-flex items-center rounded-full bg-amber-300 px-2.5 py-0.5 text-xs font-semibold text-stone-950">
                                            Paling Diminati
                                        </span>
                                    @endif
                                </div>
                                <p class="text-3xl font-bold tracking-tight">{{ $package['price'] }}</p>
                                <p class="text-sm {{ $package['highlighted'] ? 'text-stone-300' : 'text-stone-600' }}">
                                    {{ $package['description'] }}
                                </p>
                            </div>

                            <ul class="flex flex-col gap-2.5 text-sm">
                                @foreach ($package['features'] as $feature)
                                    <li class="flex items-start gap-2">
                                        <span class="mt-0.5 font-bold {{ $package['highlighted'] ? 'text-amber-300' : 'text-emerald-700' }}" aria-hidden="true">&#10003;</span>
                                        <span class="{{ $package['highlighted'] ? 'text-stone-100' : 'text-stone-700' }}">{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="mt-auto pt-2">
                                <a
                                    href="{{ $package['whatsapp_url'] }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl px-4 text-sm font-semibold transition {{ $package['highlighted'] ? 'bg-white text-stone-900 hover:bg-stone-100' : 'bg-stone-900 text-white hover:bg-stone-800' }}"
                                >
                                    Pesan Paket {{ $package['name'] }}
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="overflow-x-auto rounded-2xl border border-stone-200 bg-white shadow-xs">
                    <table class="w-full min-w-[640px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-b border-stone-200 bg-stone-100/80 text-xs font-semibold tracking-wide text-stone-700 uppercase">
                                <th class="px-5 py-4">Fitur Utama</th>
                                <th class="px-5 py-4 text-center">Essential</th>
                                <th class="px-5 py-4 text-center">Signature</th>
                                <th class="px-5 py-4 text-center">Exclusive</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($comparisonRows as $row)
                                <tr>
                                    <td class="px-5 py-3.5 font-medium text-stone-900">{{ $row['feature'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-stone-700">{{ $row['essential'] }}</td>
                                    <td class="px-5 py-3.5 text-center text-stone-700">{{ $row['signature'] }}</td>
                                    <td class="px-5 py-3.5 text-center font-medium text-stone-900">{{ $row['exclusive'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="addon" class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 sm:px-6">
                <div class="flex flex-col gap-1.5">
                    <h2 class="text-2xl font-bold tracking-tight text-stone-900 sm:text-3xl">
                        Add-On Opsional
                    </h2>
                    <p class="text-sm text-stone-600 sm:text-base">
                        Tambahkan fitur lanjutan sesuai kebutuhan privasi dan personalisasi acara Anda.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($addons as $addon)
                        <article class="flex flex-col gap-2 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                            <span class="inline-flex w-fit items-center rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-stone-700">
                                {{ $addon['badge'] }}
                            </span>
                            <h3 class="text-base font-semibold text-stone-900">{{ $addon['name'] }}</h3>
                            <p class="text-sm leading-relaxed text-stone-600">{{ $addon['description'] }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        </main>

        <footer class="border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-6 px-4 py-10 sm:flex-row sm:items-center sm:px-6">
                <div class="flex flex-col gap-1">
                    <p class="text-base font-semibold text-stone-900">{{ config('app.name') }}</p>
                    <p class="text-sm text-stone-600">
                        Siap memulai undangan digital Anda? Konsultasikan pilihan tema dan jadwal acara langsung bersama tim studio.
                    </p>
                </div>
                <a
                    href="{{ $whatsappUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl bg-emerald-700 px-6 text-sm font-semibold text-white transition hover:bg-emerald-800"
                >
                    Chat WhatsApp Business
                </a>
            </div>
        </footer>
    </body>
</html>
