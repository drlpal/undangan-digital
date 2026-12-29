<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\InvitationEvent;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LinkGeneratorController extends Controller
{
    public function show(string $slug): View
    {
        $invitation = Invitation::query()
            ->where('slug', $slug)
            ->with(['events' => fn (HasMany $query) => $query->orderBy('sort_order')])
            ->firstOrFail();

        $baseUrl = $this->resolveBaseUrl($invitation);

        /** @var array<int, array{key: string, label: string}> $sessions */
        $sessions = $invitation->events
            ->map(static fn (InvitationEvent $event): array => [
                'key' => (string) $event->session_key,
                'label' => (string) $event->event_name,
            ])
            ->unique('key')
            ->values()
            ->all();

        $canSelectSession = $invitation->package_tier === 'exclusive' && count($sessions) > 0;

        $defaultTemplate = implode("\n\n", [
            'Kepada Yth. Bapak/Ibu/Saudara/i [NAMA_TAMU]',
            "Assalamu'alaikum Wr. Wb. / Salam sejahtera,",
            "Tanpa mengurangi rasa hormat, perkenankan kami mengundang Bapak/Ibu/Saudara/i untuk hadir dan memberikan doa restu pada acara {$invitation->title}.",
            "Informasi lengkap acara dan konfirmasi kehadiran dapat diakses melalui tautan berikut:\n[LINK_UNDANGAN]",
            'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Bapak/Ibu/Saudara/i berkenan hadir. Terima kasih.',
        ]);

        return view('tools.generator', compact(
            'invitation',
            'baseUrl',
            'sessions',
            'canSelectSession',
            'defaultTemplate',
        ));
    }

    private function resolveBaseUrl(Invitation $invitation): string
    {
        $rawDomain = is_string($invitation->custom_domain) ? trim($invitation->custom_domain) : '';

        if ($rawDomain !== '') {
            $normalizedDomain = (string) preg_replace('#^https?://#i', '', $rawDomain);
            $normalizedDomain = strtolower(rtrim(trim($normalizedDomain), '/'));

            if ($normalizedDomain !== '') {
                return "https://{$normalizedDomain}";
            }
        }

        return route('invitations.show', $invitation->slug);
    }
}
