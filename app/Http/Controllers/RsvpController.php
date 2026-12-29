<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRsvpRequest;
use App\Jobs\SyncRsvpToGoogleSheetJob;
use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class RsvpController extends Controller
{
    public function index(Request $request, string $slug): JsonResponse
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($invitation->guest_lock_enabled) {
            $token = trim((string) $request->query('k', ''));
            $isValidGuest = $token !== '' && $invitation->guests()->where('token', $token)->exists();

            if (! $isValidGuest) {
                return response()->json([
                    'message' => 'Undangan ini bersifat privat.',
                ], 403);
            }
        }

        $rsvps = $invitation->rsvps()
            ->where('is_visible', true)
            ->latest()
            ->get()
            ->map(fn (Rsvp $rsvp): array => $this->formatRsvp($rsvp))
            ->values();

        return response()->json([
            'rsvps' => $rsvps,
        ]);
    }

    public function store(StoreRsvpRequest $request, string $slug): JsonResponse
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($invitation->status === 'archived') {
            return response()->json([
                'message' => 'Undangan telah diarsipkan. Pengiriman RSVP tidak lagi diterima.',
            ], 403);
        }

        $validated = $request->validated();
        $guest = null;
        $guestToken = trim((string) ($validated['guest_token'] ?? ''));

        if ($guestToken !== '') {
            $guest = $invitation->guests()
                ->where('token', $guestToken)
                ->first();
        }

        if ($invitation->guest_lock_enabled && $guest === null) {
            return response()->json([
                'message' => 'Token tamu tidak valid untuk undangan privat ini.',
            ], 403);
        }

        $guestName = $this->sanitizePlainText($validated['guest_name']);

        if ($guestName === '') {
            throw ValidationException::withMessages([
                'guest_name' => 'Nama tamu wajib diisi.',
            ]);
        }

        $sessionLabel = isset($validated['session_label'])
            ? $this->sanitizePlainText($validated['session_label'])
            : null;
        $message = isset($validated['message'])
            ? $this->sanitizePlainText($validated['message'])
            : null;

        $rsvp = $invitation->rsvps()->create([
            'guest_id' => $guest?->getKey(),
            'guest_name' => $guestName,
            'attendance_status' => $validated['attendance_status'],
            'pax_count' => (int) $validated['pax_count'],
            'session_label' => $sessionLabel !== '' ? $sessionLabel : null,
            'message' => $message !== '' ? $message : null,
            'is_visible' => true,
            'ip_hash' => hash('sha256', (string) $request->ip().config('app.key')),
        ]);

        if (filled($invitation->google_sheet_webhook_url)) {
            SyncRsvpToGoogleSheetJob::dispatch($rsvp);
        }

        return response()->json([
            'message' => 'Terima kasih atas konfirmasinya.',
            'rsvp' => $this->formatRsvp($rsvp),
        ], 201);
    }

    private function sanitizePlainText(string $value): string
    {
        $withoutBlocks = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $value) ?? '';
        $stripped = strip_tags($withoutBlocks);

        return trim((string) preg_replace('/\s+/', ' ', $stripped));
    }

    /**
     * Format an RSVP record for public JSON output without exposing sensitive fields like ip_hash.
     *
     * @return array{
     *     id: int,
     *     guest_name: string,
     *     attendance_status: string,
     *     pax_count: int,
     *     session_label: ?string,
     *     message: ?string,
     *     created_at: ?string,
     *     created_at_human: string,
     * }
     */
    private function formatRsvp(Rsvp $rsvp): array
    {
        return [
            'id' => $rsvp->id,
            'guest_name' => $rsvp->guest_name,
            'attendance_status' => $rsvp->attendance_status,
            'pax_count' => $rsvp->pax_count,
            'session_label' => $rsvp->session_label,
            'message' => $rsvp->message,
            'created_at' => $rsvp->created_at?->toIso8601String(),
            'created_at_human' => $rsvp->created_at?->diffForHumans() ?? 'Baru saja',
        ];
    }
}
