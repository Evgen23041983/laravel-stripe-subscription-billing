<?php

namespace App\Http\Middleware;

use App\Repositories\Interfaces\LumoraApiKeyRepositoryInterface;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Server-to-server auth for the Lumora funnel routes
 * (confirm-email-generation, get-lumora-email, checkEmail,
 * close-subscription) — called by the AffNet landing backend and the
 * lumora.example backend, never directly by a user's browser.
 *
 * Each partner (affnet, lumora_app) has its own key(s), stored in
 * lumora_api_keys (not .env) so they can be rotated or revoked
 * without a redeploy — a partner can have more than one active key at
 * once for an overlap window during rotation.
 *
 * This proves the caller knows one of that partner's currently-active
 * keys. It does NOT prove the end user owns the email they're passing in
 * the request body — that's the calling backend's responsibility (see
 * docs/superpowers/specs/2026-08-12-lumora-api-key-auth-design.md).
 */
class LumoraApiKeyAuth
{
    public function __construct(private LumoraApiKeyRepositoryInterface $apiKeys) {}

    public function handle(Request $request, Closure $next, string $partner): mixed
    {
        // Глобальный рубильник (config('services.lumora_api_key.enabled'),
        // .env LUMORA_API_KEY_AUTH_ENABLED, по умолчанию true) — тот же
        // паттерн, что и config('services.partner_api_key.enabled') для
        // confirm-email-generation. При false пропускает без проверки для
        // всех партнёров (affnet и lumora_app) сразу, без редеплоя.
        if (! config('services.lumora_api_key.enabled', true)) {
            return $next($request);
        }

        $providedKey = $request->header('X-Lumora-Api-Key');

        if (! $providedKey) {
            $this->reject($request, $partner, 'missing_header');

            return response()->json(['code' => 401, 'error' => 'Unauthorized'], 401);
        }

        $activeKeys = $this->apiKeys->getActiveKeys($partner);

        foreach ($activeKeys as $activeKey) {
            if (hash_equals($activeKey, $providedKey)) {
                $this->apiKeys->touchLastUsed($partner, $providedKey);

                return $next($request);
            }
        }

        $this->reject($request, $partner, $activeKeys ? 'key_mismatch' : 'no_active_keys_for_partner');

        return response()->json(['code' => 401, 'error' => 'Unauthorized'], 401);
    }

    private function reject(Request $request, string $partner, string $reason): void
    {
        Log::channel('single')->warning('Lumora API key auth failed', [
            'path' => $request->path(),
            'ip' => $request->ip(),
            'partner' => $partner,
            'reason' => $reason,
        ]);
    }
}
