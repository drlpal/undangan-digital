<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>Link Generator Tamu - {{ $invitation->title }}</title>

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
        <div
            x-data="{
                baseUrl: @js($baseUrl),
                canSelectSession: @js($canSelectSession),
                selectedSession: '',
                guestNamesInput: '',
                template: @js($defaultTemplate),
                defaultTemplate: @js($defaultTemplate),
                generatedGuests: [],
                hasGenerated: false,
                toastMessage: '',
                toastVisible: false,
                toastTimer: null,
                init() {
                    this.$watch('selectedSession', () => {
                        if (this.hasGenerated) {
                            this.buildList();
                        }
                    });
                    this.$watch('template', () => {
                        if (this.hasGenerated) {
                            this.buildList();
                        }
                    });
                },
                parseNames() {
                    return this.guestNamesInput
                        .split(/\r?\n/)
                        .map((name) => name.trim())
                        .filter((name) => name.length > 0);
                },
                buildInvitationUrl(name) {
                    const params = new URLSearchParams();
                    params.set('to', name);

                    if (this.canSelectSession && this.selectedSession !== '') {
                        params.set('sesi', this.selectedSession);
                    }

                    const separator = this.baseUrl.includes('?') ? '&' : '?';

                    return `${this.baseUrl}${separator}${params.toString()}`;
                },
                buildMessage(name, url) {
                    return this.template
                        .replaceAll('[NAMA_TAMU]', name)
                        .replaceAll('[LINK_UNDANGAN]', url);
                },
                buildWhatsAppUrl(message) {
                    return `https://wa.me/?text=${encodeURIComponent(message)}`;
                },
                buildList() {
                    const names = this.parseNames();

                    this.generatedGuests = names.map((name) => {
                        const url = this.buildInvitationUrl(name);
                        const message = this.buildMessage(name, url);

                        return {
                            name,
                            url,
                            message,
                            whatsappUrl: this.buildWhatsAppUrl(message),
                        };
                    });
                },
                generateLinks() {
                    this.buildList();
                    this.hasGenerated = true;

                    this.$nextTick(() => {
                        this.$refs.resultsSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    });
                },
                clearNames() {
                    this.guestNamesInput = '';
                    this.generatedGuests = [];
                    this.hasGenerated = false;
                },
                resetTemplate() {
                    this.template = this.defaultTemplate;
                    this.showToast('Draf pesan dikembalikan ke bawaan');
                },
                showToast(message) {
                    this.toastMessage = message;
                    this.toastVisible = true;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => {
                        this.toastVisible = false;
                    }, 2400);
                },
                copyText(text, label = 'Berhasil disalin') {
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text)
                            .then(() => this.showToast(label))
                            .catch(() => this.fallbackCopy(text, label));
                        return;
                    }

                    this.fallbackCopy(text, label);
                },
                fallbackCopy(value, label) {
                    const input = document.createElement('textarea');
                    input.value = value;
                    input.setAttribute('readonly', '');
                    input.style.position = 'fixed';
                    input.style.opacity = '0';
                    document.body.appendChild(input);
                    input.select();

                    try {
                        document.execCommand('copy');
                        this.showToast(label);
                    } finally {
                        document.body.removeChild(input);
                    }
                }
            }"
            class="mx-auto flex w-full max-w-4xl flex-col gap-6 px-4 py-8 sm:px-6 lg:py-10"
        >
            <header class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-6 shadow-xs">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center rounded-full bg-stone-900 px-3 py-1 text-xs font-medium tracking-wide text-white uppercase">
                                Link Generator Tamu
                            </span>
                            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-900 capitalize">
                                Paket {{ $invitation->package_tier }}
                            </span>
                        </div>
                        <h1 class="text-2xl font-semibold tracking-tight text-stone-900">
                            {{ $invitation->title }}
                        </h1>
                        <p class="text-sm text-stone-600">
                            Semua tautan dan pesan diproses langsung di browser Anda agar cepat dan siap kirim ke WhatsApp.
                        </p>
                    </div>

                    <a
                        href="{{ $invitation->previewUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg border border-stone-300 bg-white px-4 text-sm font-medium text-stone-800 transition hover:bg-stone-100"
                    >
                        Lihat Undangan
                    </a>
                </div>

                <div class="flex flex-wrap items-center gap-2 rounded-xl bg-stone-100 px-4 py-3 text-xs text-stone-700">
                    <span class="font-semibold text-stone-900">Domain Tautan:</span>
                    <code class="break-all font-mono text-stone-800">{{ $baseUrl }}</code>
                    @if (filled($invitation->custom_domain))
                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-medium text-emerald-800">
                            Custom Domain
                        </span>
                    @endif
                </div>

                @if ($invitation->guest_lock_enabled)
                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <strong class="font-semibold">Catatan Guest Lock:</strong> Undangan ini mengaktifkan penguncian tamu berbasis token (<code class="font-mono text-xs">?k=TOKEN</code>). Untuk tamu privat, gunakan tautan bertoken dari daftar tamu di admin panel studio.
                    </div>
                @endif
            </header>

            <section class="grid grid-cols-1 gap-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-xs">
                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="guest-names" class="text-sm font-semibold text-stone-900">
                            Daftar Nama Tamu (satu nama per baris)
                        </label>
                        <div class="flex items-center gap-3">
                            <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-1 text-xs font-medium text-stone-700">
                                <span x-text="parseNames().length">0</span>&nbsp;tamu terdeteksi
                            </span>
                            <button
                                type="button"
                                x-show="guestNamesInput.length > 0"
                                x-cloak
                                x-on:click="clearNames()"
                                class="text-xs font-medium text-stone-600 underline underline-offset-2 hover:text-stone-900"
                            >
                                Bersihkan
                            </button>
                        </div>
                    </div>
                    <textarea
                        id="guest-names"
                        rows="7"
                        x-model="guestNamesInput"
                        placeholder="Contoh:&#10;Bpk. Andi &amp; Ibu&#10;Siti Rahma&#10;Keluarga Besar PT Maju"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-4 py-3 text-sm leading-relaxed text-stone-900 placeholder:text-stone-400 focus:border-stone-900 focus:bg-white focus:outline-hidden"
                    ></textarea>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="session-select" class="text-sm font-semibold text-stone-900">
                        Pilihan Sesi Acara
                    </label>
                    <select
                        id="session-select"
                        x-model="selectedSession"
                        @disabled(! $canSelectSession)
                        class="min-h-11 w-full rounded-xl border border-stone-300 bg-white px-4 py-2.5 text-sm text-stone-900 focus:border-stone-900 focus:outline-hidden disabled:cursor-not-allowed disabled:bg-stone-100 disabled:text-stone-500"
                    >
                        <option value="">Semua Sesi (Default)</option>
                        @foreach ($sessions as $session)
                            <option value="{{ $session['key'] }}">
                                {{ $session['label'] }} ({{ $session['key'] }})
                            </option>
                        @endforeach
                    </select>
                    @if ($invitation->package_tier !== 'exclusive')
                        <p class="text-xs text-stone-500">
                            Pemisahan sesi acara (<code class="font-mono">?sesi=</code>) khusus Paket Exclusive.
                        </p>
                    @elseif (count($sessions) === 0)
                        <p class="text-xs text-stone-500">
                            Belum ada sesi acara yang ditambahkan pada undangan ini.
                        </p>
                    @else
                        <p class="text-xs text-stone-500">
                            Pilih sesi tertentu untuk menambahkan parameter <code class="font-mono">&amp;sesi=</code> pada setiap tautan.
                        </p>
                    @endif
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label for="message-template" class="text-sm font-semibold text-stone-900">
                            Draf Pesan Pengantar WhatsApp
                        </label>
                        <button
                            type="button"
                            x-on:click="resetTemplate()"
                            class="text-xs font-medium text-stone-600 underline underline-offset-2 hover:text-stone-900"
                        >
                            Reset Draf
                        </button>
                    </div>
                    <textarea
                        id="message-template"
                        rows="8"
                        x-model="template"
                        class="w-full rounded-xl border border-stone-300 bg-stone-50/50 px-4 py-3 text-sm leading-relaxed text-stone-900 focus:border-stone-900 focus:bg-white focus:outline-hidden"
                    ></textarea>
                    <p class="flex flex-wrap items-center gap-2 text-xs text-stone-600">
                        <span>Variabel otomatis yang didukung:</span>
                        <code class="rounded bg-stone-100 px-1.5 py-0.5 font-mono font-medium text-stone-900">[NAMA_TAMU]</code>
                        <code class="rounded bg-stone-100 px-1.5 py-0.5 font-mono font-medium text-stone-900">[LINK_UNDANGAN]</code>
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <button
                        type="button"
                        x-on:click="generateLinks()"
                        class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-stone-900 px-6 text-sm font-semibold text-white transition hover:bg-stone-800 sm:w-auto"
                    >
                        Buat Daftar Tautan
                    </button>
                    <span class="text-xs text-stone-500">
                        Deep link menggunakan <code class="font-mono">https://wa.me/?text=</code> agar aman bagi nomor WhatsApp Anda.
                    </span>
                </div>
            </section>

            <section
                x-ref="resultsSection"
                x-show="hasGenerated"
                x-cloak
                class="flex flex-col gap-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold text-stone-900">
                        Daftar Tautan Siap Kirim (<span x-text="generatedGuests.length">0</span>)
                    </h2>
                </div>

                <div
                    x-show="generatedGuests.length === 0"
                    class="rounded-2xl border border-dashed border-stone-300 bg-white p-8 text-center text-sm text-stone-600"
                >
                    Belum ada nama tamu yang dimasukkan. Silakan ketik atau tempel minimal satu nama tamu di kolom di atas.
                </div>

                <ul class="flex flex-col gap-4" x-show="generatedGuests.length > 0">
                    <template x-for="(item, idx) in generatedGuests" :key="idx + '-' + item.name">
                        <li class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-5 shadow-xs">
                            <div class="flex flex-col gap-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-stone-100 px-2 text-xs font-semibold text-stone-700" x-text="idx + 1"></span>
                                    <h3 class="text-base font-semibold text-stone-900" x-text="item.name"></h3>
                                </div>
                                <p class="break-all font-mono text-xs text-stone-600" x-text="item.url"></p>
                            </div>

                            <pre
                                class="max-h-40 overflow-y-auto whitespace-pre-wrap rounded-xl bg-stone-50 p-3 font-sans text-xs leading-relaxed text-stone-700"
                                x-text="item.message"
                            ></pre>

                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                                <button
                                    type="button"
                                    x-on:click="copyText(item.message, 'Pesan berhasil disalin')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-stone-300 bg-white px-4 text-sm font-medium text-stone-900 transition hover:bg-stone-100"
                                >
                                    Salin Pesan
                                </button>
                                <a
                                    :href="item.whatsappUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-emerald-700 px-4 text-sm font-semibold text-white transition hover:bg-emerald-800"
                                >
                                    Kirim ke WhatsApp
                                </a>
                            </div>
                        </li>
                    </template>
                </ul>
            </section>

            <div
                x-show="toastVisible"
                x-transition.opacity
                x-cloak
                role="status"
                aria-live="polite"
                class="fixed bottom-5 left-1/2 z-50 -translate-x-1/2 rounded-xl bg-stone-900 px-4 py-2.5 text-sm font-medium text-white shadow-lg"
                x-text="toastMessage"
            ></div>
        </div>
    </body>
</html>
