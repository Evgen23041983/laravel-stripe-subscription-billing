<?php

namespace App\Http\Controllers;

use App\Library\BinomClickApi;
use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\CommandRepositoryInterface;
use App\Repositories\Interfaces\DeliveryChargeSMSRepositoryInterface;
use App\Repositories\Interfaces\DeliveryMessageSMSRepositoryInterface;
use App\Repositories\Interfaces\MessageStatusRepositoryInterface;
use App\Repositories\Interfaces\MessageTypeRepositoryInterface;
use App\Repositories\Interfaces\OperatorRepositoryInterface;
use App\Repositories\Interfaces\PartnerSetupRepositoryInterface;
use App\Repositories\Interfaces\RebillRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\ServiceSetupDataRepositoryInterface;
use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use App\Repositories\Interfaces\TestNumbersRepositoryInterface;
use App\Repositories\Interfaces\UserFlagRepositoryInterface;
use App\Repositories\MessageTypeRepository;
use App\Repositories\PartnerSetupRepository;
use App\Repositories\ServiceSetupDataRepository;
use App\Traits\CurlTrait;
use App\Traits\GetCapaTrait;
use App\Traits\GuzzleTrait;
use App\Traits\LogsTrait;
use App\Traits\NotificationTrait;
use App\Traits\PostBackTrait;
use App\Traits\RandomizerTrait;
use App\Traits\SendGoodBySms;
use App\Traits\SendSubmitMessageTrait;
use App\Traits\ShortLinkTrait;
use App\Traits\TelegramTrait;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Http\JsonResponse;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;

class TestController extends Controller
{
    private ServiceRepositoryInterface $serviceRepository;
    private DeliveryChargeSMSRepositoryInterface $deliveryChargeSMSRepository;
    private SessionClickIdRepositoryInterface $sessionClickIdRepository;
    private MessageStatusRepositoryInterface $messageStatusRepository;
    private CommandRepositoryInterface $commandRepository;
    private OperatorRepositoryInterface $operatorRepository;
    private DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository;
    private RebillRepositoryInterface $rebillRepository;
    private ClickIdRepositoryInterface $clickIdRepository;
    private PartnerSetupRepositoryInterface $partnerSetupRepository;
    private MessageTypeRepository $messageTypeRepository;
    private ServiceSetupDataRepository $serviceSetupDataRepository;
    private TestNumbersRepositoryInterface $testNumbersRepository;
    private array $mainData;
    private array $arr;
    private string $message;
    private $randLink;
    private UserFlagRepositoryInterface $userFlagRepository;
    protected $baseUrl = 'https://mobiforu.com';

    public function __construct(
        ServiceRepositoryInterface            $serviceRepository,
        DeliveryChargeSMSRepositoryInterface  $deliveryChargeSMSRepository,
        SessionClickIdRepositoryInterface     $sessionClickIdRepository,
        MessageStatusRepositoryInterface      $messageStatusRepository,
        CommandRepositoryInterface            $commandRepository,
        OperatorRepositoryInterface           $operatorRepository,
        DeliveryMessageSMSRepositoryInterface $deliveryMessageSMSRepository,
        RebillRepositoryInterface             $rebillRepository,
        ClickIdRepositoryInterface            $clickIdRepository,
        PartnerSetupRepositoryInterface       $partnerSetupRepository,
        MessageTypeRepositoryInterface        $messageTypeRepository,
        ServiceSetupDataRepositoryInterface   $serviceSetupDataRepository,
        TestNumbersRepositoryInterface        $testNumbersRepository,
        UserFlagRepositoryInterface           $userFlagRepository
    )
    {
        $this->serviceRepository = $serviceRepository;
        $this->deliveryChargeSMSRepository = $deliveryChargeSMSRepository;
        $this->sessionClickIdRepository = $sessionClickIdRepository;
        $this->messageStatusRepository = $messageStatusRepository;
        $this->commandRepository = $commandRepository;
        $this->operatorRepository = $operatorRepository;
        $this->deliveryMessageSMSRepository = $deliveryMessageSMSRepository;
        $this->rebillRepository = $rebillRepository;
        $this->clickIdRepository = $clickIdRepository;
        $this->partnerSetupRepository = $partnerSetupRepository;
        $this->messageTypeRepository = $messageTypeRepository;
        $this->serviceSetupDataRepository = $serviceSetupDataRepository;
        $this->testNumbersRepository = $testNumbersRepository;
        $this->userFlagRepository = $userFlagRepository;
    }


    use ShortLinkTrait,
        LogsTrait,
        CurlTrait,
        SendGoodBySms,
        RandomizerTrait,
        GuzzleTrait,
        TelegramTrait,
        GetCapaTrait,
        PostBackTrait,
        NotificationTrait,
        SendSubmitMessageTrait,
        GetCapaTrait;



    public function test()
    {
       $arr_y = [
           962775376665,
962775202987,
962775063503,
962781768117,
962779409075,
962782956540,
962771155515,
962791310107,
962790874676,
962797137419,
962776484542,
962790920125,
962782650637,
962780963423,
962785729171,
962795351614,
962778298189,
962785251035,
962782488086,
962792557153,
962776330429,
962781250347,
962770593539,
962788777121,
962788885079,
962772081763,
962770265036,
962791222658,
962782234705,
962780128182,
962782566162,
962776969604,
962776119618,
962796033921,
962796641453,
962785284441,
962796769518,
962775712760,
962772419769,
962775275028,
962782661814,
962782341222,
962781249368,
962796137413,
962782254697,
962778382548,
962790071316,
962772289532,
962772392043,
962772392043,
962777796521,
962780859149,
962779701208,
962791528114,
962776509585,
962781814726,
962778031347,
962797660029,
962785323214,
962781394686,
962781563180,
962797423309
       ];
       $arr_s = [
           962776119618,
962772081763,
962770593539,
962776330429,
962776484542,
962779409075,
962775202987,
962797423309,
962797660029,
962791528114,
962790071316,
962796137413,
962796769518,
962775712760,
962796033921,
962791222658,
962792557153,
962795351614,
962790920125,
962797137419,
962790874676,
962791310107,
962796641453,
962781563180,
962781394686,
962788885079,
962785323214,
962781814726,
962780859149,
962782254697,
962781249368,
962782341222,
962782661814,
962785284441,
962782566162,
962780128182,
962782234705,
962788777121,
962775275028,
962781250347,
962782488086,
962785251035,
962785729171,
962780963423,
962782650637,
962782956540,
962781768117,
962779701208,
962777796521,
962778382548,
962772419769
       ];

       dd(array_diff($arr_y,$arr_s));
    }

    public function parseCustomLog(string $filePath): array
    {
        if (!file_exists($filePath)) {
            return [];
        }

        $content = file_get_contents($filePath);

        // Ищем все блоки Array ( ... )
        preg_match_all('/Array\s*\((.*?)\)/s', $content, $matches);

        $result = [];

        foreach ($matches[1] as $rawBlock) {
            $parsed = $this->convertToArray($rawBlock);

            if (!empty($parsed)) {
                $result[] = $parsed;
            }
        }

        return $result;
    }

    private function convertToArray(string $text): array
    {
        $lines = explode("\n", trim($text));

        $arr = [];

        foreach ($lines as $line) {
            $line = trim($line);

            // Формат: [key] => value
            if (preg_match('/^\[(.+?)\]\s*=>\s*(.*)$/', $line, $m)) {
                $key = trim($m[1]);
                $val = trim($m[2]);

                $arr[$key] = $val;
            }
        }

        return $arr;
    }




    private function handleActivate($id, $session, $status, $event_date, $msisdn, $operator_id, $status_code, $coreClickId): void
    {
        $isSuccess = $status === 'SUCCESS';
        $messageStatus = $this->messageStatusRepository->getMesaageStatus($status_code);

        if (!$isSuccess) {
            $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub($id, $session, $messageStatus, 1, $event_date, 0, 0);
            return;
        }

        if ($this->deliveryChargeSMSRepository->getSubBySessionService($session)) return;

        $landingName = substr($session, strrpos($session, '_') + 1);
        $serviceData = $this->serviceRepository->getServiceDataByNameLP($landingName);
        if (!$serviceData) return;

        $randLink = self::getRandomString(6);
        $userFlagId = $this->userFlagRepository->addAndGetUserFlag($randLink);
        $operatorCode = $this->operatorRepository->getOperatorIdByCode($operator_id);

        $lidId = $this->deliveryChargeSMSRepository->createDeliveryChargeSms(
            $serviceData['serviceId'], 1, $id, $session, $msisdn,
            $serviceData['keywordName'], $serviceData['stopName'],
            $operatorCode['id'], $userFlagId, $event_date
        );
        dump($lidId);

        $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub($id, $session, $messageStatus, 1, $event_date, 0, 0);


        if (empty($coreClickId)) return;

        $clickIdLog = $this->clickIdRepository->getClickIdFromLog($coreClickId);

        if (!$clickIdLog) return;

        $clickIdId = $this->clickIdRepository->createClickId(
            $clickIdLog['coreClickId'],
            $clickIdLog['binomClickId'],
            $clickIdLog['partnerClickId'],
            $clickIdLog['partnerId'],
            $clickIdLog['pubId'],
            $clickIdLog['sourceId'],
            $clickIdLog['companyId'],
            $clickIdLog['comeInTime'],
            $clickIdLog['registerTime'],
            $clickIdLog['sub1'],
            $clickIdLog['sub2'],
            $clickIdLog['sub3'],
            $clickIdLog['sub4'],
            $clickIdLog['sub5'],
            $clickIdLog['sub6'],
            $clickIdLog['isApi'],
            $clickIdLog['os'] ?? '',
            $clickIdLog['id_user_agent'] ?? '',
        );

        $this->deliveryChargeSMSRepository->updateIdClickId($session, $clickIdId);

    }

    private function handleDeactivate($id, $session, $status, $event_date, $status_code): void
    {
        if ($status !== 'SUCCESS') return;



        $this->deliveryChargeSMSRepository->updateIsUnsubscribedTest($session, $event_date);
    }

    private function handleCharge($id, $session, $event_date, $status_code, $price, $welcome_charge, $operator_id, $msisdn): void
    {
        $messageStatus = $this->messageStatusRepository->getMesaageStatus($status_code);
        if ($welcome_charge ==='true')  {
            $this->deliveryMessageSMSRepository->createDeliveryMessageSMSSub(
                $id, $session, $messageStatus, 2, $event_date, $price, true
            );
        } else {
            $this->rebillRepository->createRebill($msisdn, $id, $session, $messageStatus, $event_date);
        }

    }

    private function handleSuspend(array $data): void
    {

    }

    private function handleDefault(array $data): void
    {

    }


}
