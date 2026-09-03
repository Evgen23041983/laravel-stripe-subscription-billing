<?php

namespace App\Services;

use App\Library\TMTAPI;
use App\Repositories\Interfaces\PartnerHashRepositoryInterface;
use App\Repositories\Interfaces\PartnerRepositoryInterface;
use App\Services\Interfaces\ClickIdServiceInterface;
use App\Services\Interfaces\PartnerHashServiceInterface;
use App\Services\Interfaces\sub_interfaces\PinSubscribeServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Thin orchestration layer for partner integrations: resolves an LP `hash`
 * (bound to a partner/company/service), then forwards the request on to the
 * exact same logic the public /addDataWRAPI and /confirm-email-generation
 * routes already run (ClickIdService::insertClickIdAPI and
 * PinSubscribeService::addNumber) — no separate server, no duplicated
 * click-tracking/checkout logic.
 */
class PartnerHashService extends MainService implements PartnerHashServiceInterface
{
    public function __construct(
        private readonly PartnerRepositoryInterface $partnerRepository,
        private readonly PartnerHashRepositoryInterface $partnerHashRepository,
        private readonly ClickIdServiceInterface $clickIdService,
        private readonly PinSubscribeServiceInterface $pinSubscribeService,
        private readonly TMTAPI $tmtapi,
    ) {
        parent::__construct();
    }

    /**
     * POST /create_api: issues a fresh hash + a fresh api_key for the given
     * partner_id, bound to a brand-new company row (companies.id is
     * whatever auto_increment gives next — no lookup/reuse by name).
     *
     * No auth on this route itself — partner_id is trusted directly from
     * request input. It's an external identifier (partners.partner_id),
     * not the internal partners.id used as the FK target elsewhere. A
     * partner is identified by the (partner_id, pub_id) pair, not
     * partner_id alone — the same partner_id with a different pub_id
     * (affiliate_id) is a distinct partner row, not an update of the
     * existing one. If no partner matches that pair yet, one is created on
     * the spot. api_key is regenerated on every call and overwrites
     * partners.api_key for a matched row (mirrors how `hash` itself is
     * freshly generated on every call, not reused) — the previous key
     * stops working the moment a new one is issued.
     *
     * Writes straight into partner_hashes — the same table
     * PinSubscribeService::addEmailLumora() resolves the hash through
     * via findActiveHash().
     */
    public function createApi($request): JsonResponse
    {
        $this->saveLog('input', 'smsAuthorize', $request->all());

        $partnerId = trim((string) $request->input('partner_id'));

        if ($partnerId === '') {
            return $this->createApiErrorResponse('Invalid or missing partner_id', 401);
        }

        $pub = (int) ($request->input('affiliate_id') ?? 0);
        $lp_url = $request->input('lp_url') ?? null;

        $service = strtolower((string) $request->input('service_short_name')) ?: null;

        $hash = self::getRandomString(32);
        $apiKey = self::getRandomString(32);

        try {
            $partner = $this->partnerRepository->findByPartnerId($partnerId, $pub);

            if ($partner) {
                $internalId = $partner['id'];
                $this->partnerRepository->updateApiKey($internalId, $apiKey);
            } else {
                $internalId = $this->partnerRepository->create([
                    'partner_id' => $partnerId,
                    'api_key' => $apiKey,
                    'api_key_active' => true,
                    'pub_id' => $pub,
                    'is_active' => true,
                ]);
            }

            $companyId = $this->partnerHashRepository->createCompany();

            $this->partnerHashRepository->createHash([
                'hash' => $hash,
                'partner_id' => $internalId,
                'pub_id' => $pub,
                'company_id' => $companyId,
                'service' => $service,
                'plan' => $request->input('plan') ?? 'trial',
                'lp_url' => $lp_url,
            ]);
        } catch (\Throwable $e) {
            // Логируем сюда же (а не только в стандартный laravel.log),
            // чтобы падение INSERT'а (например, из-за ещё не накаченной
            // на этой БД миграции) было видно прямо в этом файле рядом с
            // 'input' — иначе после ошибки 'response' просто молчит.
            $this->saveLog('error', 'smsAuthorize', $e->getMessage());

            return $this->createApiErrorResponse('Failed to create partner hash: '.$e->getMessage(), 500);
        }

        $payload = [
            'campaign_id' => $companyId,
            'api_key' => $apiKey,
            'hash' => $hash,
        ];

        $this->saveLog('response', 'smsAuthorize', json_encode($payload));

        return response()->json($payload);
    }

    private function createApiErrorResponse(string $message, int $status): JsonResponse
    {
        $payload = ['status' => 'error', 'message' => $message];
        $this->saveLog('response', 'smsAuthorize', json_encode($payload));

        return response()->json($payload, $status);
    }
}
