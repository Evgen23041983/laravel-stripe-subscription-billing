<?php

namespace App\Repositories\Interfaces;

interface DeliveryMessageSMSRepositoryInterface
{
    /**
     * @param $messageId
     * @param $sessionId
     * @param $messageStatusId
     * @param $messageTypesId
     * @param $time
     * @return bool
     */
    public function createDeliveryMessageSMS($messageId, $sessionId, $messageStatusId, $messageTypesId, $time): bool;

    /**
     * @param $sessionId
     * @param $messageId
     * @return mixed
     */
    public function getDeliveryMessageSMS($sessionId, $messageId): mixed;

    /**
     * @param $messageStatus
     * @return mixed
     */
    public function getMessageStatusId($messageStatus): mixed;

    /**
     * @param $deliveryMessageSMSId
     * @param $messageStatusesId
     * @return int
     */
    public function updateDeliveryMessageSMS($deliveryMessageSMSId, $messageStatusesId): int;

    /**
     * @param $sessionId
     * @param $idMessageStatus
     * @return mixed
     */
    public function getSessionCancelled($sessionId, $idMessageStatus): mixed;

    public function getOperatorTypeId(mixed $sessionId);
}
