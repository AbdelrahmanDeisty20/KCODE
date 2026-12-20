<?php

namespace App\Http\Controllers\API\Genral;

use App\Http\Controllers\Controller;
use App\Services\CookieConsentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CookieConsentController extends Controller
{
    public function __construct(private CookieConsentService $cookieConsentService) {}

    public function show(Request $request): JsonResponse
    {
        $userId = auth('sanctum')->check() ? auth('sanctum')->id() : null;
        $token = $this->resolveConsentToken($request);
        $revision = $request->query('revision');

        $record = $this->cookieConsentService->getCurrent(
            $userId,
            $token,
            is_string($revision) && $revision !== '' ? $revision : null
        );

        return response()->json([
            'ok'     => true,
            'status' => true,
            'data'   => $record,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'revision'      => ['required', 'string', 'max:64'],
            'history'       => ['required', 'boolean'],
            'speed'         => ['required', 'boolean'],
            'locale'        => ['nullable', 'string', 'in:ar,en'],
            'consent_token' => ['nullable', 'string', 'max:120'],
        ]);

        $userId = auth('sanctum')->check() ? auth('sanctum')->id() : null;
        $token = $this->resolveConsentToken($request);

        $saved = $this->cookieConsentService->commit(
            $validated,
            $userId,
            $token,
            $request->ip(),
            $request->userAgent()
        );

        $response = response()->json([
            'ok'      => true,
            'status'  => true,
            'message' => __('messages.cookie_consent_saved'),
            'data'    => $saved,
        ]);

        if (!empty($saved['consent_token'])) {
            $response->withCookie(cookie(
                'kc_consent_token',
                $saved['consent_token'],
                CookieConsentService::CONSENT_TTL_DAYS * 24 * 60,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'Lax'
            ));
        }

        return $response;
    }

    public function destroy(Request $request): JsonResponse
    {
        $userId = auth('sanctum')->check() ? auth('sanctum')->id() : null;
        $token = $this->resolveConsentToken($request);
        $revision = $request->input('revision');

        $record = $this->cookieConsentService->withdraw(
            $userId,
            $token,
            is_string($revision) && $revision !== '' ? $revision : null
        );

        return response()->json([
            'ok'     => true,
            'status' => true,
            'data'   => $record,
        ]);
    }

    private function resolveConsentToken(Request $request): ?string
    {
        $candidate = $request->input('consent_token')
            ?? $request->header('X-Consent-Token')
            ?? $request->cookie('kc_consent_token');

        return is_string($candidate) && trim($candidate) !== '' ? trim($candidate) : null;
    }
}
