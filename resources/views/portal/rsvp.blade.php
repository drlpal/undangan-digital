@php
    $statusLabels = [
        'hadir' => 'Hadir',
        'tidak_hadir' => 'Tidak Hadir',
        'ragu' => 'Masih Ragu',
    ];

    $statusBadges = [
        'hadir' => 'bg-emerald-100 text-emerald-900',
        'tidak_hadir' => 'bg-rose-100 text-rose-900',
        'ragu' => 'bg-amber-100 text-amber-900',
    ];

    $exportParams = array_filter([
        'client_dashboard_token' => $invitation->client_dashboard_token,
        'status' => $activeStatus,
    ], static fn ($value): bool => $value !== null && $value !== '');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Portal RSVP Klien - {{ $invitation->title }}</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased">
        <main class="mx-auto flex w-full max-w-6xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-10">
            <header class="flex flex-col gap-5 rounded-2xl border border-stone-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-stone-900 px-3 py-1 text-xs font-medium tracking-wide text-white uppercase">
                                Portal Pantau RSVP Klien
                            </span>
                            <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-medium text-stone-700 capitalize">
                                Status: {{ $invitation->status }}
                            </span>
                        </div>
                        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">
                            {{ $invitation->title }}
                        </h1>
                        <p class="text-sm text-stone-600">
                            Pantau estimasi porsi katering, moderasi ucapan tamu, dan unduh rekap kehadiran kapan saja. Simpan tautan ini secara privat.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <a
                            href="{{ route('client.rsvp.export', array_merge($exportParams, ['format' => 'xlsx'])) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800"
                        >
                            Unduh Excel (.xlsx)
                        </a>
                        <a
                            href="{{ route('client.rsvp.export', array_merge($exportParams, ['format' => 'csv'])) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-stone-300 bg-white px-4 text-sm font-medium text-stone-800 transition hover:bg-stone-100"
                        >
                            Unduh CSV (.csv)
                        </a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-3 border-t border-stone-100 pt-4 text-sm">
                    <a
                        href="{{ $invitation->previewUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-medium text-stone-700 underline underline-offset-4 hover:text-stone-900"
                    >
                        Buka Halaman Undangan
                    </a>
                    <span class="text-stone-300" aria-hidden="true">|</span>
                    <a
                        href="{{ $invitation->linkGeneratorUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="font-medium text-stone-700 underline underline-offset-4 hover:text-stone-900"
                    >
                        Buka Link Generator Tamu
                    </a>
                </div>
            </header>

            @if (session('portal_notice'))
                <div
                    role="status"
                    class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900"
                >
                    {{ session('portal_notice') }}
                </div>
            @endif

            <section aria-label="Ringkasan Kehadiran" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <article class="flex flex-col gap-1 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <span class="text-xs font-medium tracking-wide text-stone-500 uppercase">Total Responden</span>
                    <p class="text-3xl font-bold text-stone-900">{{ $summary['total_respondents'] }}</p>
                    <span class="text-xs text-stone-600">Seluruh konfirmasi masuk</span>
                </article>

                <article class="flex flex-col gap-1 rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 shadow-xs">
                    <span class="text-xs font-medium tracking-wide text-emerald-900 uppercase">Total Tamu Hadir</span>
                    <p class="text-3xl font-bold text-emerald-900">{{ $summary['total_attending_pax'] }}</p>
                    <span class="text-xs text-emerald-800">
                        Estimasi porsi katering ({{ $summary['attending_count'] }} responden hadir)
                    </span>
                </article>

                <article class="flex flex-col gap-1 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <span class="text-xs font-medium tracking-wide text-stone-500 uppercase">Tidak Hadir</span>
                    <p class="text-3xl font-bold text-rose-700">{{ $summary['not_attending_count'] }}</p>
                    <span class="text-xs text-stone-600">Responden berhalangan</span>
                </article>

                <article class="flex flex-col gap-1 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                    <span class="text-xs font-medium tracking-wide text-stone-500 uppercase">Masih Ragu</span>
                    <p class="text-3xl font-bold text-amber-700">{{ $summary['unsure_count'] }}</p>
                    <span class="text-xs text-stone-600">Menunggu kepastian</span>
                </article>
            </section>

            <section class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-lg font-semibold text-stone-900">Daftar RSVP &amp; Ucapan</h2>

                    <nav aria-label="Filter status kehadiran" class="flex flex-wrap items-center gap-2">
                        @php
                            $tabs = [
                                null => 'Semua',
                                'hadir' => 'Hadir',
                                'tidak_hadir' => 'Tidak Hadir',
                                'ragu' => 'Masih Ragu',
                            ];
                        @endphp
                        @foreach ($tabs as $tabKey => $tabLabel)
                            @php
                                $isActive = $activeStatus === $tabKey;
                                $tabParams = $tabKey === null
                                    ? ['client_dashboard_token' => $invitation->client_dashboard_token]
                                    : ['client_dashboard_token' => $invitation->client_dashboard_token, 'status' => $tabKey];
                            @endphp
                            <a
                                href="{{ route('client.rsvp', $tabParams) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl px-3.5 text-sm font-medium transition {{ $isActive ? 'bg-stone-900 text-white' : 'border border-stone-200 bg-stone-50 text-stone-700 hover:bg-stone-100' }}"
                            >
                                {{ $tabLabel }}
                            </a>
                        @endforeach
                    </nav>
                </div>

                @if ($rsvps->isEmpty())
                    <div class="rounded-xl border border-dashed border-stone-300 bg-stone-50 px-6 py-10 text-center text-sm text-stone-600">
                        Belum ada data RSVP untuk filter ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                            <thead>
                                <tr class="border-b border-stone-200 text-xs font-semibold tracking-wide text-stone-500 uppercase">
                                    <th class="px-3 py-3">Nama Tamu</th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-3 py-3">Pax</th>
                                    <th class="px-3 py-3">Sesi</th>
                                    <th class="px-3 py-3">Ucapan</th>
                                    <th class="px-3 py-3">Waktu</th>
                                    <th class="px-3 py-3">Tampilan</th>
                                    <th class="px-3 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100">
                                @foreach ($rsvps as $rsvp)
                                    <tr class="align-top">
                                        <td class="px-3 py-3.5 font-medium text-stone-900">
                                            {{ $rsvp->guest_name }}
                                        </td>
                                        <td class="px-3 py-3.5">
                                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $statusBadges[$rsvp->attendance_status] ?? 'bg-stone-100 text-stone-700' }}">
                                                {{ $statusLabels[$rsvp->attendance_status] ?? ucfirst($rsvp->attendance_status) }}
                                            </span>
                                        </td>
                                        <td class="px-3 py-3.5 text-stone-700">
                                            {{ $rsvp->pax_count }} org
                                        </td>
                                        <td class="px-3 py-3.5 text-stone-600">
                                            {{ filled($rsvp->session_label) ? $rsvp->session_label : '-' }}
                                        </td>
                                        <td class="max-w-xs px-3 py-3.5 text-stone-700">
                                            @if (filled($rsvp->message))
                                                <p class="whitespace-pre-line break-words leading-relaxed">{{ $rsvp->message }}</p>
                                            @else
                                                <span class="text-stone-400">-</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3.5 text-xs text-stone-500">
                                            {{ $rsvp->created_at?->format('d M Y H:i') ?? '-' }}
                                        </td>
                                        <td class="px-3 py-3.5">
                                            @if ($rsvp->is_visible)
                                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-800">
                                                    Ditampilkan
                                                </span>
                                            @else
                                                <span class="inline-flex items-center rounded-full bg-stone-200 px-2.5 py-1 text-xs font-medium text-stone-700">
                                                    Disembunyikan
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3.5 text-right">
                                            <form
                                                method="POST"
                                                action="{{ route('client.rsvp.toggle-visibility', ['client_dashboard_token' => $invitation->client_dashboard_token, 'rsvp' => $rsvp->id]) }}"
                                            >
                                                @csrf
                                                @if ($activeStatus !== null)
                                                    <input type="hidden" name="status" value="{{ $activeStatus }}">
                                                @endif
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-lg border px-3.5 text-xs font-semibold transition {{ $rsvp->is_visible ? 'border-stone-300 bg-white text-stone-800 hover:bg-stone-100' : 'border-emerald-700 bg-emerald-700 text-white hover:bg-emerald-800' }}"
                                                >
                                                    {{ $rsvp->is_visible ? 'Sembunyikan' : 'Tampilkan' }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($rsvps->hasPages())
                        <div class="pt-2">
                            {{ $rsvps->links() }}
                        </div>
                    @endif
                @endif
            </section>
        </main>
    </body>
</html>
