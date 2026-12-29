<?php

namespace App\Observers;

use App\Models\Invitation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class InvitationObserver
{
    public function saved(Invitation $invitation): void
    {
        $this->clearDomainCache($invitation->custom_domain);

        if ($invitation->wasChanged('custom_domain')) {
            $this->clearDomainCache($invitation->getOriginal('custom_domain'));
        }
    }

    public function deleted(Invitation $invitation): void
    {
        $this->clearDomainCache($invitation->custom_domain);
    }

    public function forceDeleted(Invitation $invitation): void
    {
        $this->clearDomainCache($invitation->custom_domain);

        if (filled($invitation->slug)) {
            Storage::disk('public')->deleteDirectory("invitations/{$invitation->slug}");
        }
    }

    private function clearDomainCache(?string $domain): void
    {
        if (blank($domain)) {
            return;
        }

        $normalized = strtolower(trim($domain));
        Cache::forget("invitation:domain:{$normalized}");
    }
}