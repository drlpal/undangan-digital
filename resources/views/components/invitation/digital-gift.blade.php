@props(['gifts' => collect()])

@php
    $giftsList = collect($gifts);
@endphp

@if ($giftsList->isNotEmpty())
    <section
        id="gifts"
        x-data="{
            toastVisible: false,
            toastTimer: null,
            copyAccount(accountNumber) {
                const showToast = () => {
                    this.toastVisible = true;
                    clearTimeout(this.toastTimer);
                    this.toastTimer = setTimeout(() => { this.toastVisible = false; }, 2200);
                };

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(accountNumber)
                        .then(showToast)
                        .catch(() => this.fallbackCopy(accountNumber, showToast));
                    return;
                }

                this.fallbackCopy(accountNumber, showToast);
            },
            fallbackCopy(value, onDone) {
                const input = document.createElement('textarea');
                input.value = value;
                input.setAttribute('readonly', '');
                input.style.position = 'fixed';
                input.style.opacity = '0';
                document.body.appendChild(input);
                input.select();
                try {
                    document.execCommand('copy');
                    onDone();
                } finally {
                    document.body.removeChild(input);
                }
            }
        }"
        class="theme-section"
    >
        <h2>Amplop Digital</h2>

        <ul class="theme-list">
            @foreach ($giftsList as $gift)
                <li class="theme-card flex flex-col gap-2">
                    <h3>{{ $gift->provider_name }}</h3>
                    <p class="font-mono text-base font-medium">{{ $gift->account_number }}</p>
                    <p class="theme-muted">a.n. {{ $gift->account_holder }}</p>

                    @if (is_string($gift->qris_image_path) && filled($gift->qris_image_path))
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($gift->qris_image_path) }}"
                            alt="QRIS {{ $gift->provider_name }}"
                            loading="lazy"
                            decoding="async"
                            class="max-w-52 rounded-md border border-gray-200"
                        >
                    @endif

                    <div>
                        <button
                            type="button"
                            x-on:click="copyAccount(@js((string) $gift->account_number))"
                            class="theme-btn inline-flex min-h-11 items-center justify-center"
                        >
                            Salin Nomor Rekening
                        </button>
                    </div>
                </li>
            @endforeach
        </ul>

        <div
            x-show="toastVisible"
            x-transition.opacity
            x-cloak
            role="status"
            class="fixed bottom-5 left-1/2 z-50 -translate-x-1/2 rounded-md bg-gray-900 px-4 py-2 text-sm text-white shadow-sm"
        >
            Berhasil disalin
        </div>
    </section>
@endif
