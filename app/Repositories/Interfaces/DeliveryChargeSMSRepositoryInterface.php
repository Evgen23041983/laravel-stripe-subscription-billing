<?php

namespace App\Repositories\Interfaces;

interface DeliveryChargeSMSRepositoryInterface
{
    /**
     * @param  $operatorTypeId,
     */
    public function createDeliveryChargeSmsOt($serviceId, $commandId, $messageId, $sessionId, $msisdn, $content, $operatorId, $userFlagId, $time);

    public function getForAdmin($msIsDn): array;

    public function getForAdminClickId($msIsDn): array;

    public function getForAdminClickIdBinomId($binomId): array;

    public function getForAdminOt($msIsDn): array;

    public function getForAdminClickIdOt($msIsDn): array;

    public function loadAllSmsSubscribeCSV($dateStart, $dateEnd): array;

    public function loadAllSmsSubscribeCsvOt($dateStart, $dateEnd): array;

    public function loadAllSmsSubscribeCsvOtOld($dateStart, $dateEnd): array;

    public function loadAllSmsSubscribeCSVClickIdNullOt($dateStart, $dateEnd): array;

    public function loadAllSmsSubscribeCSVClickIdNull($dateStart, $dateEnd): array;

    /**
     * @return int
     */
    public function updateIsUnsubscribed($sessionId);

    /**
     * @return int
     */
    public function updateIsUnsubscribedMsisdn($msisdn);

    /**
     * @return int
     */
    public function createDeliveryChargeSmsSbs($msisdn, $sessionId, $operatorId, $userFlagId);

    /**
     * @return string|null
     */
    public function getSessionIdByMsisdn($msisdn);

    /**
     * Latest delivery_charge_smses_sbs row's is_unsubscribed/unsubscription_time
     * for this msisdn (= email in the Lumora/Stripe flow — see
     * PinSubscribeService::sendCloseSubscriptionRequest /
     * ReportService::handleStripeSubscriptionDeleted, both of which write
     * here via updateIsUnsubscribedMsisdn). Used by
     * CheckDataService::checkEmailSubscription.
     */
    public function findLatestByMsisdn($msisdn): ?array;

    public function checkSubscriptionNumber($number, $businessNumber, $keyword): mixed;

    /**
     * @param  $clickIdId
     */
    public function updateIdClickId($sessionId, $idClickId): int;

    /**
     * Sub-вариант updateIdClickId для Stripe/подписочного флоу (см.
     * ReportService::handleStripeInvoiceFirstPayment).
     */
    public function updateIdClickIdSub($sessionId, $idClickId): int;

    public function getClickIdData($sessionId): mixed;
}
