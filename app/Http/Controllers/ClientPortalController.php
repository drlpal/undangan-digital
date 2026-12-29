<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\Rsvp;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Rap2hpoutre\FastExcel\FastExcel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientPortalController extends Controller
{
    /**
     * @var array<int, string>
     */
    private const VALID_STATUSES = ['hadir', 'tidak_hadir', 'ragu'];

    public function show(Request $request, string $clientDashboardToken): View
    {
        $invitation = $this->findInvitationByToken($clientDashboardToken);

        $summaryRow = $invitation->rsvps()
            ->selectRaw('COUNT(*) as total_respondents')
            ->selectRaw("COALESCE(SUM(CASE WHEN attendance_status = 'hadir' THEN pax_count ELSE 0 END), 0) as total_attending_pax")
            ->selectRaw("COALESCE(SUM(CASE WHEN attendance_status = 'hadir' THEN 1 ELSE 0 END), 0) as attending_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN attendance_status = 'tidak_hadir' THEN 1 ELSE 0 END), 0) as not_attending_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN attendance_status = 'ragu' THEN 1 ELSE 0 END), 0) as unsure_count")
            ->first();

        /** @var array{total_respondents: int, total_attending_pax: int, attending_count: int, not_attending_count: int, unsure_count: int} $summary */
        $summary = [
            'total_respondents' => (int) ($summaryRow?->total_respondents ?? 0),
            'total_attending_pax' => (int) ($summaryRow?->total_attending_pax ?? 0),
            'attending_count' => (int) ($summaryRow?->attending_count ?? 0),
            'not_attending_count' => (int) ($summaryRow?->not_attending_count ?? 0),
            'unsure_count' => (int) ($summaryRow?->unsure_count ?? 0),
        ];

        $activeStatus = $this->normalizeStatusFilter($request->query('status'));

        $rsvps = $invitation->rsvps()
            ->when($activeStatus !== null, fn ($query) => $query->where('attendance_status', $activeStatus))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        return view('portal.rsvp', compact('invitation', 'summary', 'rsvps', 'activeStatus'));
    }

    public function toggleVisibility(Request $request, string $clientDashboardToken, int $rsvp): RedirectResponse|JsonResponse
    {
        $invitation = $this->findInvitationByToken($clientDashboardToken);

        /** @var Rsvp $record */
        $record = $invitation->rsvps()->findOrFail($rsvp);
        $record->is_visible = ! $record->is_visible;
        $record->save();

        if ($request->expectsJson()) {
            return response()->json([
                'id' => $record->id,
                'is_visible' => (bool) $record->is_visible,
            ]);
        }

        $redirectParams = ['client_dashboard_token' => $invitation->client_dashboard_token];
        $activeStatus = $this->normalizeStatusFilter($request->input('status', $request->query('status')));

        if ($activeStatus !== null) {
            $redirectParams['status'] = $activeStatus;
        }

        $notice = $record->is_visible
            ? "Ucapan dari {$record->guest_name} kembali ditampilkan di halaman undangan."
            : "Ucapan dari {$record->guest_name} berhasil disembunyikan.";

        return redirect()
            ->route('client.rsvp', $redirectParams)
            ->with('portal_notice', $notice);
    }

    public function export(Request $request, string $clientDashboardToken): StreamedResponse
    {
        $invitation = $this->findInvitationByToken($clientDashboardToken);
        $format = strtolower((string) $request->query('format', 'xlsx')) === 'csv' ? 'csv' : 'xlsx';
        $activeStatus = $this->normalizeStatusFilter($request->query('status'));

        $rsvps = $invitation->rsvps()
            ->when($activeStatus !== null, fn ($query) => $query->where('attendance_status', $activeStatus))
            ->latest()
            ->get();

        $rows = $rsvps->map(function (Rsvp $rsvp) use ($format): array {
            $guestName = (string) $rsvp->guest_name;
            $sessionLabel = (string) ($rsvp->session_label ?? '');
            $message = (string) ($rsvp->message ?? '');

            if ($format === 'csv') {
                $guestName = $this->sanitizeCsvCell($guestName);
                $sessionLabel = $this->sanitizeCsvCell($sessionLabel);
                $message = $this->sanitizeCsvCell($message);
            }

            return [
                'Nama Tamu' => $guestName,
                'Status Kehadiran' => $this->formatAttendanceStatus((string) $rsvp->attendance_status),
                'Jumlah Tamu (Pax)' => (int) $rsvp->pax_count,
                'Sesi' => $sessionLabel,
                'Ucapan' => $message,
                'Tampilkan di Undangan' => $rsvp->is_visible ? 'Ya' : 'Tidak',
                'Waktu RSVP' => $rsvp->created_at?->format('Y-m-d H:i:s') ?? '',
            ];
        });

        $slug = Str::slug((string) $invitation->slug) ?: 'undangan';
        $fileName = "rsvp-{$slug}-".now()->format('Ymd-His').".{$format}";
        $tempPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'rsvp-portal-'.Str::ulid().".{$format}";

        (new FastExcel($rows))
            ->escapeFormulas()
            ->export($tempPath);

        $contentType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()->streamDownload(function () use ($tempPath): void {
            try {
                readfile($tempPath);
            } finally {
                @unlink($tempPath);
            }
        }, $fileName, [
            'Content-Type' => $contentType,
        ]);
    }

    private function findInvitationByToken(string $token): Invitation
    {
        $trimmed = trim($token);

        if ($trimmed === '') {
            abort(404);
        }

        return Invitation::query()
            ->where('client_dashboard_token', $trimmed)
            ->firstOrFail();
    }

    private function normalizeStatusFilter(mixed $status): ?string
    {
        if (! is_string($status)) {
            return null;
        }

        $normalized = strtolower(trim($status));

        return in_array($normalized, self::VALID_STATUSES, true) ? $normalized : null;
    }

    private function formatAttendanceStatus(string $status): string
    {
        return match ($status) {
            'hadir' => 'Hadir',
            'tidak_hadir' => 'Tidak Hadir',
            'ragu' => 'Masih Ragu',
            default => ucfirst($status),
        };
    }

    /**
     * Neutralize spreadsheet formula triggers in CSV exports because FastExcel::escapeFormulas() only emits StringCell for XLSX.
     */
    private function sanitizeCsvCell(string $value): string
    {
        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'{$value}";
        }

        return $value;
    }
}
