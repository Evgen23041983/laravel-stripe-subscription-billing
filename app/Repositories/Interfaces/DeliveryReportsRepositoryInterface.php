<?php

namespace App\Repositories\Interfaces;

interface DeliveryReportsRepositoryInterface
{
    /**
     * @param $command
     * @param $messageId
     * @param $msisdn
     * @param $sessionId
     * @param $messageRef
     * @param $businessNumber
     * @param $messageStatus
     * @param $messageStatusText
     * @param $time
     */
    public function addDeliveryReports($command, $messageId, $msisdn, $sessionId, $messageRef, $businessNumber, $messageStatus, $messageStatusText, $time);
}
