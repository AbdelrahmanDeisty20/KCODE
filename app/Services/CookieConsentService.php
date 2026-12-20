<?php

namespace App\Services;

use App\Models\CookieConsent;
use App\Models\Setting;
use Illuminate\Support\Str;

class CookieConsentService
{
    public const CONSENT_TTL_DAYS = 180;

    public function getCurrent(?int $userId, ?string $token, ?string $expectedRevision = null): ?array
    {
        $activeRevision = $expectedRevision ?: (string) Setting::get('cookie_consent_revision', '1');

        $query = CookieConsent::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when(!$userId && $token, fn ($q) => $q->where('consent_token', $token))
            ->where('revision', $activeRevision)
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (!$userId && !$token) {
            return null;
        }

        /** @var CookieConsent|null $record */
        $record = $query->first();
        if (!$record || $record->isExpired()) {
            return null;
        }

        return $this->formatRecord($record);
    }

    public function commit(array $data, ?int $userId, ?string $token, ?string $ip, ?string $userAgent): array
    {
        $consentToken = trim((string) ($data['consent_token'] ?? $token ?? ''));
        if ($consentToken === '') {
            $consentToken = (string) Str::uuid();
        }

        $history = (bool) $data['history'];
        $speed = (bool) ($data['speed'] ?? false);
        $revision = (string) $data['revision'];
        $locale = (string) ($data['locale'] ?? app()->getLocale() ?? 'ar');
        $expiresAt = now()->addDays(self::CONSENT_TTL_DAYS);
        $withdrawnAt = (!$history && !$speed) ? now() : null;

        $lookup = $userId
            ? ['user_id' => $userId, 'revision' => $revision]
            : ['consent_token' => $consentToken, 'revision' => $revision];

        $record = CookieConsent::updateOrCreate($lookup, [
            'user_id'       => $userId,
            'consent_token' => $consentToken,
            'revision'      => $revision,
            'history'       => $history,
            'speed'         => $speed,
            'locale'        => $locale,
            'expires_at'    => $expiresAt,
            'withdrawn_at'  => $withdrawnAt,
            'ip_hash'       => $ip ? hash('sha256', $ip) : null,
            'user_agent'    => $userAgent ? substr($userAgent, 0, 255) : null,
        ]);

        return $this->formatRecord($record);
    }

    public function withdraw(?int $userId, ?string $token, ?string $revision = null): ?array
    {
        $activeRevision = $revision ?: (string) Setting::get('cookie_consent_revision', '1');

        if (!$userId && !$token) {
            return null;
        }

        $record = CookieConsent::query()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when(!$userId && $token, fn ($q) => $q->where('consent_token', $token))
            ->where('revision', $activeRevision)
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return null;
        }

        $record->update([
            'history'      => false,
            'speed'        => false,
            'withdrawn_at' => now(),
        ]);

        return $this->formatRecord($record->fresh());
    }

    public function formatRecord(CookieConsent $record): array
    {
        return [
            'revision'      => (string) $record->revision,
            'history'       => (bool) $record->history,
            'speed'         => (bool) $record->speed,
            'locale'        => $record->locale,
            'expiresAt'     => $record->expires_at?->toIso8601String(),
            'withdrawnAt'   => $record->withdrawn_at?->toIso8601String(),
            'savedAt'       => $record->updated_at?->toIso8601String(),
            'consent_token' => $record->consent_token,
        ];
    }
}
