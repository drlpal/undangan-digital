<?php

namespace App\Jobs;

use App\Models\Rsvp;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SyncRsvpToGoogleSheetJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 15;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public Rsvp $rsvp,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $invitation = $this->rsvp->invitation;

        if ($invitation === null || blank($invitation->google_sheet_webhook_url)) {
            return;
        }

        $payload = [
            'invitation_slug' => $invitation->slug,
            'rsvp_id' => $this->rsvp->id,
            'guest_name' => $this->rsvp->guest_name,
            'attendance_status' => $this->rsvp->attendance_status,
            'pax_count' => $this->rsvp->pax_count,
            'session_label' => $this->rsvp->session_label ?? '',
            'message' => $this->rsvp->message ?? '',
            'created_at' => $this->rsvp->created_at?->toIso8601String(),
        ];

        Http::connectTimeout(3)
            ->timeout(10)
            ->acceptJson()
            ->post((string) $invitation->google_sheet_webhook_url, $payload)
            ->throw();
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Failed to sync RSVP to Google Sheet webhook.', [
            'rsvp_id' => $this->rsvp->id,
            'invitation_id' => $this->rsvp->invitation_id,
            'error' => $exception?->getMessage(),
        ]);
    }
}
