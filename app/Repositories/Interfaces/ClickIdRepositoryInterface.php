<?php

namespace App\Repositories\Interfaces;

interface ClickIdRepositoryInterface
{
    /**
     * @param  null  $os
     * @param  null  $idUserAgent
     */
    public function createClickIdLog($core_click_id, $binom_click_id, $aff_click_id, $affiliate_id, $pid, $source_id, $company_id, $sub1, $sub2, $sub3, $sub4, $sub5, $os = null, $idUserAgent = null): mixed;

    public function getClickIdLog($coreClickId);

    /**
     * Sub-вариант createClickId для Stripe/подписочного флоу (см.
     * ReportService::handleStripeInvoiceFirstPayment) — та же запись в
     * click_ids, что и IDEX-флоу через createClickId.
     */
    public function createClickIdSub($core_click_id, $binom_click_id, $partner_click_id, $partner_id, $pub_id, $source_id, $company_id, $come_in_time, $registerTime, $sub1, $sub2, $sub3, $sub4, $sub5, $sub6, $isApi, $os, $idUserAgent = null): int;

    public function updateClickIdsRate($rate, $lidId, $disablePostback): int;

    public function getClickIdFromLog($coreClickId): mixed;

    public function getClickData($coreClickId): mixed;

    public function getFakeClickId($pubId, $serviceName): ?array;

    public function getFakeClickIdPartner($pubId): ?array;

    public function insertClickLogTemp($countDays): void;

    public function deleteClickLog($countDays): void;

    public function updateClickButton($clickid): void;

    public function updateClickButtonApi($clickid): void;

    public function checkPostBackByClickId($coreClickId): string;

    public function loadResClickIdLog($dateStart, $dateEnd);

    public function updateOsClickId($clickIdId, $os): int;

    public function getDoubleConversion(string $coreClickId, string $binomClickId, string $partnerClickId): bool;
}
