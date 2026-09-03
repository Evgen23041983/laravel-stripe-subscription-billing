<?php

namespace App\Services;

use App\Jobs\insertClickIdAPI;
use App\Repositories\Interfaces\ClickIdRepositoryInterface;
use App\Repositories\Interfaces\PartnerSetupRepositoryInterface;
use App\Repositories\Interfaces\ServiceRepositoryInterface;
use App\Repositories\Interfaces\UserAgentRepositoryInterface;
use App\Services\Interfaces\ClickIdServiceInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;

/**
 * Class ClickIdService
 * @package App\Services
 */
class ClickIdService extends MainService implements ClickIdServiceInterface
{
    public array $arr = [];
    private ClickIdRepositoryInterface $clickIdRepository;
    private ServiceRepositoryInterface $serviceRepository;
    private PartnerSetupRepositoryInterface $partnerSetupRepository;
    protected UserAgentRepositoryInterface $userAgentRepository;

    public function __construct(
        ClickIdRepositoryInterface $clickIdRepository,
        ServiceRepositoryInterface $serviceRepository,
        PartnerSetupRepositoryInterface $partnerSetupRepository,
        UserAgentRepositoryInterface $userAgentRepository
    )
    {
        parent::__construct();
        $this->clickIdRepository = $clickIdRepository;
        $this->serviceRepository = $serviceRepository;
        $this->partnerSetupRepository = $partnerSetupRepository;
        $this->userAgentRepository = $userAgentRepository;
    }


    public function clickIdService($request)
    {
        $data = $request->all();
        $idUserAgent = null;

        if (array_key_exists('userAgent', $data) && $data['userAgent'] != 'unknown') {

            $idUserAgent = $this->getIdAgent($data);

        }

       $this->clickIdRepository->createClickIdLogTemp(
            $request->core_click_id,
            $request->binom_click_id,
            $request->aff_click_id,
            $request->affiliate_id,
            $request->pid,
            $request->sub2, //source_id
            $request->company_id,
//            $request->service,
            $request->sub1,
            $request->sub2,
            $request->sub3,
            $request->sub4,
            $request->sub5,
            $request->os_name??null,
            $idUserAgent
        );

            $this->clickIdRepository->createClickIdLog(
            $request->core_click_id,
            $request->binom_click_id,
            $request->aff_click_id,
            $request->affiliate_id,
            $request->pid,
            $request->sub2, //source_id
            $request->company_id,
//            $request->service,
            $request->sub1,
            $request->sub2,
            $request->sub3,
            $request->sub4,
            $request->sub5,
            $request->os_name??null,
            $idUserAgent
        );

        return Response::json(['code' => 'SUCCESS'], 200);
    }


    public function insertClickIdAPI($request)
    {
        $data = $request->all();
        if (array_key_exists('userAgent', $data) && $data['userAgent'] != 'unknown') {

            $idUserAgent = $this->getIdAgent($data);

            $data['idUserAgent'] = $idUserAgent;

        }

        $this->clickIdRepository->createClickIdAPI($data);
        $this->clickIdRepository->createClickIdAPITemp($data);


        $resCheckAccess = json_encode([
            'status' => 200,
            'sendDataResult' => [
                'status' => 200,
                'statusText' => 'OK',
            ],
            'serviceConfiguration' => [
                'status' => 200,
                'statusText' => 'OK',
            ]
        ]);

        http_response_code(200);

        return $resCheckAccess;
    }

    /**
     * @return string
     */
    public function insertClickLogTemp(): string
    {
        $this->saveLog('cron', 'test', 'table clickId_log cleared');
        $this->clickIdRepository->insertClickLogTemp(2);
        sleep(60);
        $this->clickIdRepository->deleteClickLog(2);
        return 'table clickId_log cleared';
    }

    public function delClickLog(): string
    {

        DB::table('click_ids_log')
            ->whereRaw('click_ids_log.come_in_time < NOW() - INTERVAL ? DAY', [2])
            ->delete();

        return 'table clickId_log cleared';
    }

    /**
     * @param $data
     * @return int
     */
    public function getIdAgent($data): int
    {
        $userAgentData = $this->parseUserAgent($data['userAgent']);

        if (array_key_exists('ip', $data)) {
            $ip = $data['ip'];
        } else {
            $ip = 'unknown';
        }

        $userAgentData['ip'] = $ip;
        $userAgentData['row'] = $data['userAgent'];

        return $this->userAgentRepository->addUserAgent($userAgentData);
    }

}
