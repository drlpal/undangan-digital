<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invitation_id',
    'guest_id',
    'guest_name',
    'attendance_status',
    'pax_count',
    'session_label',
    'message',
    'is_visible',
    'ip_hash',
])]
class Rsvp extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'pax_count' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(InvitationGuest::class, 'guest_id');
    }
}