<?php
namespace App\Library;

use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\DeliveryChargeSMSRepositoryInterface;
use App\Repositories\Interfaces\DeliveryMessageSMSRepositoryInterface;
use App\Repositories\Interfaces\OperatorRepositoryInterface;
use App\Repositories\Interfaces\RebillRepositoryInterface;
use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use App\Services\Interfaces\sub_interfaces\ReportNTHServiceInterface;
use App\Traits\CurlTrait;
use App\Traits\DeviceNameTrait;
use App\Traits\LogsTrait;
use App\Traits\PostBackTrait;

class NotificationNTH
{
    use CurlTrait, LogsTrait, DeviceNameTrait, PostBackTrait;

    protected DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository;
    protected RebillRepositoryInterface $rebillRepository;
    protected DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository;
    protected OperatorRepositoryInterface $operatorRepository;
    protected SessionClickIdRepositoryInterface $sessionClickIdRepository;
    protected ClickIdRepositoryInterface $clickIdRepository;

    const STATUS_SEND_STOP = 6; //если юзер отправил слово STOP
    public function __construct(
        DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository,
        RebillRepositoryInterface $rebillRepository,
        DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository,
        OperatorRepositoryInterface $operatorRepository,
        SessionClickIdRepositoryInterface $sessionClickIdRepository,
        ClickIdRepositoryInterface $clickIdRepository
    )
    {
        $this->deliveryChargeSMSRepository = $deliveryChargeSMSRepository;
        $this->rebillRepository = $rebillRepository;
        $this->deliveryMessageSMSRepository = $deliveryMessageSMSRepository;
        $this->operatorRepository = $operatorRepository;
        $this->sessionClickIdRepository = $sessionClickIdRepository;
        $this->clickIdRepository = $clickIdRepository;
    }

    public function handleRecurrentPayment($subscriptionId, $notificationId, $msisdn, $statusNumberId, $time, $serviceData, $commandId): void
    {
        $session = $this->deliveryChargeSMSRepository->getSubBySessionService($subscriptionId);

        if (isset($session)) {
            $this->rebillRepository->createRebill($msisdn, $notificationId, $subscriptionId, $statusNumberId, $time);
        } else {
            $sendData = [
                'command' => 'getSubscription',
                'username' => $serviceData['username'],
                'password' => $serviceData['password'],
                'serviceCode' => $serviceData['serviceCode'],
                'msisdn' => $msisdn,
                'subscriptionId' => $subscriptionId,
            ];

            $result = $this->getCurl('https://mp.mobile-gw.com:9443', $sendData, 'Content-Type: application/x-www-form-urlencoded');
            $getSubscription = json_decode(json_encode(simplexml_load_string($result, "SimpleXMLElement", LIBXML_NOCDATA)), true);

            $this->saveLog('output getSubscription', 'notification', $getSubscription);

            if ($getSubscription['resultCode'] == 100) {
                $this->processSubscription($getSubscription, $serviceData, $commandId, $notificationId, $subscriptionId, $msisdn, $time,$statusNumberId);
            }
        }
    }


// Обработка команды deliverSessionState
    public function handleDeliverSessionState($statusNumberId, $statusText, $notificationId, $sessionId, $time, $serviceData, $serviceCode): void
    {
        if ($statusNumberId == self::STATUS_SEND_STOP) { // если юзер отправил слово STOP
            $this->saveLog('unsub', 'notification', $statusText);
            $this->deliveryChargeSMSRepository->updateIsUnsubscribed($sessionId); // отписываем в delivery_charge_SMSes

            $sessionClosed = $this->deliveryMessageSMSRepository->getSessionCancelled($sessionId, 6);

            if (!$sessionClosed) { // доп проверка, что сессия закрыта
                $this->deliveryMessageSMSRepository->createDeliveryMessageSMS(
                    $notificationId,
                    $sessionId,
                    $statusNumberId,
                    2,
                    $time
                );
                // Закрытие сессии
                // $this->closeSubscription($serviceData, $serviceCode, $sessionId);
            }
        } elseif ($statusNumberId != 3) { // все остальные случаи записываем в delivery_message_SMSes
            $messageType = ($statusNumberId == 5) ? 2 : 1;
            $this->deliveryMessageSMSRepository->createDeliveryMessageSMS(
                $notificationId,
                $sessionId,
                $statusNumberId,
                $messageType,
                $time
            );
        }
    }

    private function processSubscription($getSubscription, $serviceData, $commandId, $notificationId, $subscriptionId, $msisdn, $time, $statusNumberId): void
    {
        $lidId = $this->deliveryChargeSMSRepository->createDeliveryChargeSms(
            $serviceData['serviceId'],
            $commandId,
            $notificationId,
            $subscriptionId,
            $msisdn,
            $serviceData['keyword'],
            $serviceData['stopName'],
            $this->operatorRepository->getOperatorIdByCode($getSubscription['subscription']['operatorCode']),
            1
        );

        $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub(
            $notificationId,
            $subscriptionId,
            $statusNumberId,
            1,
            $time
        );

        $coreClickId = $this->sessionClickIdRepository->getCorClickId($subscriptionId);
        $this->saveLog('$coreClickId', 'notification', $coreClickId);

        if (isset($coreClickId)) {
            $clickIdLog = $this->clickIdRepository->getClickIdFromLog($coreClickId);

            if (isset($clickIdLog)) {
                $clickIdId = $this->clickIdRepository->createClickId(
                    $clickIdLog['core_click_id'],
                    $clickIdLog['binom_click_id'],
                    $clickIdLog['partner_click_id'],
                    $clickIdLog['partner_id'],
                    $clickIdLog['pub_id'],
                    $clickIdLog['source_id'],
                    $clickIdLog['company_id'],
                    $clickIdLog['come_in_time'],
                    date("Y-m-d H:i:s"),
                    $clickIdLog['sub_1'],
                    $clickIdLog['sub_2'],
                    $clickIdLog['sub_3'],
                    $clickIdLog['sub_4'],
                    $clickIdLog['sub_5'],
                    $clickIdLog['sub_6'],
                    $clickIdLog['is_api'],
                    $clickIdLog['placement'],
                    $this->getDevicesName($clickIdLog),
                    $clickIdLog['id_user_agent']
                );

                $this->deliveryChargeSMSRepository->updateIdClickId($subscriptionId, $clickIdId);
                $this->sendPostBack($clickIdLog, $serviceData, $getSubscription['subscription']['operatorCode'], 'Flourish');
            }
        }
    }
}
