<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckDataRequest;
use App\Http\Requests\StatisticRequest;
use App\Services\Interfaces\StatisticServiceInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class StatasticController extends Controller
{
    protected StatisticServiceInterface $statisticService;
    public function __construct(StatisticServiceInterface $statisticService)
    {
        $this->statisticService = $statisticService;
    }

    public function getRawDataAPI(Request $request){
        if ($this->validateGetRequestRawDataAPI($request)) {
            return $this->statisticService->getRawDataAPI($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);

    }

    public function getRawDataAPIAdmin(Request $request){
        if ($this->validateGetRequestRawDataAPI($request)) {
            return $this->statisticService->getRawDataAPIAdmin($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);

    }

    public function checkApiNumber(Request $request){
        if ($this->validateMsisdnGetRequest($request)) {
            return $this->statisticService->checkApiNumber($request);
        }

        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);


    }

    public function getRawDataAPIAction(Request $request): bool|string
    {
        return $this->statisticService->getRawDataAPIAction($request);
    }

    /**
     * @param Request $request
     * @return bool
     */
    private function validateGetRequestRawDataAPI(Request $request): bool
    {
        return (new StatisticRequest($request))->validateGetRawDataAPI();
    }

    public function getRawDataAPICSV(Request $request){
        if ($this->validateReportDailyData($request)) {
            return $this->statisticService->getRawDataAPICSV($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);
    }

    public function getLookupData(Request $request)
    {
        return $this->statisticService->getLookupData($request);
    }

    public function getReportDailyData(Request $request)
    {
        if ($this->validateReportDailyData($request)) {
            return response()->json([
             $this->statisticService->getReportDailyData($request->all())
            ]);
        }

        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);

    }

    public function getReportDataWithRebills(Request $request){
        if ($this->validateReportDailyData($request)) {
            return response()->json([
                $this->statisticService->getReportDataWithRebills($request->all())
            ]);
        }

        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);
    }

    private function validateReportDailyData(Request $request): bool
    {
        return (new StatisticRequest($request))->getReportDailyData();
    }

    private function validateMsisdnGetRequest(Request $request): bool
    {
        return (new CheckDataRequest($request))->validateNumberGet();
    }
}
