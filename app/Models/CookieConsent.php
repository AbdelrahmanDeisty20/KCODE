<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CookieConsent extends Model
{
    protected $fillable = [
        'user_id',
        'consent_token',
        'revision',
        'history',
        'speed',
        'locale',
        'expires_at',
        'withdrawn_at',
        'ip_hash',
        'user_agent',
    ];

    protected $casts = [
        'history'      => 'boolean',
        'speed'        => 'boolean',
        'expires_at'   => 'datetime',
        'withdrawn_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }
}
