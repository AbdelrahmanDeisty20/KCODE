<?php

namespace App\Models;

use Illuminate\Support\Carbon;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;
use Throwable;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    protected $table = 'personal_access_tokens';

    /**
     * Debounce frequent `last_used_at` writes and ignore transient lock contention
     * so parallel API requests sharing a token do not fail with HTTP 500.
     */
    public function save(array $options = []): bool
    {
        if ($this->exists && $this->isOnlyLastUsedAtDirty()) {
            $previousLastUsedAt = $this->getRawOriginal('last_used_at');
            if ($previousLastUsedAt !== null) {
                $previous = Carbon::parse($previousLastUsedAt);
                if ($previous->gt(now()->subMinutes(5))) {
                    $this->attributes['last_used_at'] = $previousLastUsedAt;
                    $this->syncOriginalAttribute('last_used_at');

                    return true;
                }
            }

            try {
                return parent::save($options);
            } catch (Throwable $e) {
                if ($this->isLockContentionException($e)) {
                    report($e);

                    return true;
                }

                throw $e;
            }
        }

        return parent::save($options);
    }

    private function isOnlyLastUsedAtDirty(): bool
    {
        $dirty = array_keys($this->getDirty());

        return in_array('last_used_at', $dirty, true)
            && array_diff($dirty, ['last_used_at', 'updated_at']) === [];
    }

    private function isLockContentionException(Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'lock wait timeout')
            || str_contains($message, 'deadlock')
            || str_contains($message, 'database is locked');
    }
}
