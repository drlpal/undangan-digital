<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'invitation_id',
    'token',
    'guest_name',
    'allowed_sessions',
    'max_pax',
])]
class InvitationGuest extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'allowed_sessions' => 'array',
            'max_pax' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InvitationGuest $guest) {
            if (blank($guest->token)) {
                $guest->token = Str::random(24);
            }
        });
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class, 'guest_id');
    }
}