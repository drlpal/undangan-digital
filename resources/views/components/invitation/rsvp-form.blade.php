@props([
    'invitation',
    'rsvps' => collect(),
    'guestName' => '',
    'guest' => null,
    'guestToken' => null,
])

@php
    $rsvpsList = collect($rsvps)->filter(static fn ($item): bool => (bool) $item->is_visible);
    $maxPax = max(1, (int) ($guest?->max_pax ?? 5));
    $isArchived = $invitation->status === 'archived';
    $endpoint = filled($invitation->slug)
        ? route('api.invitations.rsvp.store', ['slug' => $invitation->slug])
        : '';
    $initialGuestName = is_string($guestName) && $guestName !== 'Tamu Undangan' ? $guestName : '';
@endphp

<section
    id="rsvp"
    x-data="{
        endpoint: @js($endpoint),
        guestToken: @js($guestToken ?? ''),
        guestName: @js($initialGuestName),
        attendanceStatus: 'hadir',
        paxCount: 1,
        sessionLabel: '',
        message: '',
        website: '',
        submitting: false,
        successMessage: '',
        errorMessage: '',
        newWishes: [],
        statusLabel(status) {
            if (status === 'hadir') return 'Hadir';
            if (status === 'tidak_hadir') return 'Tidak Hadir';
            return 'Ragu';
        },
        async submit() {
            if (this.submitting || ! this.endpoint) return;
            this.submitting = true;
            this.successMessage = '';
            this.errorMessage = '';

            try {
                const csrfToken = document.querySelector('meta[name=csrf-token]')?.getAttribute('content')
                    || this.$refs.form?.querySelector('input[name=_token]')?.value
                    || '';

                const response = await fetch(this.endpoint, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        guest_name: this.guestName,
                        attendance_status: this.attendanceStatus,
                        pax_count: this.attendanceStatus === 'tidak_hadir' ? 0 : Number(this.paxCount),
                        session_label: this.sessionLabel || null,
                        message: this.message || null,
                        guest_token: this.guestToken || null,
                        website: this.website,
                    }),
                });

                const payload = await response.json().catch(() => ({}));

                if (! response.ok) {
                    const firstError = payload.errors ? Object.values(payload.errors)[0]?.[0] : null;
                    this.errorMessage = firstError || payload.message || 'Gagal mengirim RSVP. Silakan coba lagi.';
                    return;
                }

                if (payload.rsvp) {
                    this.newWishes.unshift(payload.rsvp);
                }

                this.successMessage = payload.message || 'Terima kasih atas konfirmasinya.';
                this.message = '';
            } catch (error) {
                this.errorMessage = 'Terjadi gangguan jaringan. Silakan coba lagi.';
            } finally {
                this.submitting = false;
            }
        }
    }"
    class="theme-section flex flex-col gap-4"
>
    <h2>RSVP &amp; Ucapan</h2>

    @if ($isArchived)
        <div class="theme-card">
            <p class="theme-muted">Undangan ini telah diarsipkan. Formulir RSVP sudah ditutup (mode baca-saja).</p>
        </div>
    @else
        <form x-ref="form" x-on:submit.prevent="submit()" class="theme-card flex flex-col gap-3">
            @csrf

            <div class="hidden" aria-hidden="true">
                <label for="rsvp-website">Website</label>
                <input id="rsvp-website" type="text" name="website" x-model="website" tabindex="-1" autocomplete="off">
            </div>

            @if ($guestToken)
                <input type="hidden" name="guest_token" value="{{ $guestToken }}">
            @endif

            <div class="flex flex-col gap-1">
                <label for="rsvp-guest-name" class="text-sm font-medium">Nama Tamu</label>
                <input
                    id="rsvp-guest-name"
                    type="text"
                    name="guest_name"
                    maxlength="80"
                    required
                    x-model="guestName"
                    class="min-h-11 rounded-md border border-gray-300 px-3 py-2 text-sm"
                >
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="flex flex-col gap-1">
                    <label for="rsvp-status" class="text-sm font-medium">Status Kehadiran</label>
                    <select
                        id="rsvp-status"
                        name="attendance_status"
                        required
                        x-model="attendanceStatus"
                        x-on:change="if (attendanceStatus === 'tidak_hadir') { paxCount = 0 } else if (paxCount < 1) { paxCount = 1 }"
                        class="min-h-11 rounded-md border border-gray-300 px-3 py-2 text-sm"
                    >
                        <option value="hadir">Hadir</option>
                        <option value="tidak_hadir">Tidak Hadir</option>
                        <option value="ragu">Ragu</option>
                    </select>
                </div>

                <div class="flex flex-col gap-1" x-show="attendanceStatus !== 'tidak_hadir'">
                    <label for="rsvp-pax" class="text-sm font-medium">Jumlah Tamu</label>
                    <select
                        id="rsvp-pax"
                        name="pax_count"
                        x-model.number="paxCount"
                        class="min-h-11 rounded-md border border-gray-300 px-3 py-2 text-sm"
                    >
                        @for ($i = 1; $i <= $maxPax; $i++)
                            <option value="{{ $i }}">{{ $i }} Orang</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div class="flex flex-col gap-1">
                <label for="rsvp-message" class="text-sm font-medium">Ucapan / Doa</label>
                <textarea
                    id="rsvp-message"
                    name="message"
                    rows="3"
                    maxlength="500"
                    x-model="message"
                    class="rounded-md border border-gray-300 px-3 py-2 text-sm"
                ></textarea>
            </div>

            <p x-show="successMessage" x-text="successMessage" role="status" class="text-sm text-green-700"></p>
            <p x-show="errorMessage" x-text="errorMessage" role="alert" class="text-sm text-red-700"></p>

            <div>
                <button
                    type="submit"
                    x-bind:disabled="submitting"
                    class="theme-btn inline-flex min-h-11 items-center justify-center px-6"
                >
                    <span x-show="! submitting">Kirim</span>
                    <span x-show="submitting">Mengirim...</span>
                </button>
            </div>
        </form>
    @endif

    <ul class="theme-list" x-show="newWishes.length > 0 || {{ $rsvpsList->isNotEmpty() ? 'true' : 'false' }}">
        <template x-for="wish in newWishes" :key="wish.id">
            <li class="theme-card flex flex-col gap-1">
                <h3 x-text="wish.guest_name"></h3>
                <p x-show="wish.message" x-text="wish.message"></p>
                <p class="theme-muted text-xs" x-text="statusLabel(wish.attendance_status)"></p>
            </li>
        </template>

        @foreach ($rsvpsList as $rsvp)
            <li class="theme-card flex flex-col gap-1">
                <h3>{{ $rsvp->guest_name }}</h3>
                @if (filled($rsvp->message))
                    <p>{{ $rsvp->message }}</p>
                @endif
                <p class="theme-muted text-xs">{{ $rsvp->attendance_status }}</p>
            </li>
        @endforeach
    </ul>
</section>
