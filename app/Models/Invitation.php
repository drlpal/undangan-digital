<?php

namespace App\Models;

use App\Observers\InvitationObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

#[ObservedBy([InvitationObserver::class])]
#[Fillable([
    'slug',
    'custom_domain',
    'package_tier',
    'theme_id',
    'theme_options',
    'status',
    'photo_mode',
    'guest_lock_enabled',
    'title',
    'couple_or_host',
    'media_assets',
    'client_dashboard_token',
    'google_sheet_webhook_url',
    'expires_at',
])]
class Invitation extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'theme_options' => 'array',
            'photo_mode' => 'boolean',
            'guest_lock_enabled' => 'boolean',
            'couple_or_host' => 'array',
            'media_assets' => 'array',
            'google_sheet_webhook_url' => 'encrypted',
            'expires_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Invitation $invitation) {
            if (blank($invitation->client_dashboard_token)) {
                $invitation->client_dashboard_token = Str::random(64);
            }
        });
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvitationEvent::class)->orderBy('sort_order');
    }

    public function gifts(): HasMany
    {
        return $this->hasMany(InvitationGift::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    public function previewUrl(): string
    {
        return Route::has('invitations.show')
            ? route('invitations.show', $this->slug)
            : url("/{$this->slug}");
    }

    public function linkGeneratorUrl(): string
    {
        return Route::has('tools.generator')
            ? route('tools.generator', $this->slug)
            : url("/tools/generator/{$this->slug}");
    }

    public function rsvpPortalUrl(): string
    {
        return Route::has('client.rsvp')
            ? route('client.rsvp', $this->client_dashboard_token)
            : url("/klien/rsvp/{$this->client_dashboard_token}");
    }
}
