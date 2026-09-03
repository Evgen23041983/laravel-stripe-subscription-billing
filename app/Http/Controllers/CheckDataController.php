<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckDataRequest;
use App\Services\Interfaces\CheckDataServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;

class CheckDataController extends Controller
{
    protected CheckDataServiceInterface $checkDataService;
    public function __construct(CheckDataServiceInterface $checkDataService)
    {
        $this->checkDataService = $checkDataService;
    }

    /**
     * @param Request $request
     * @return string|null
     */
    public function checkEmailSubscription(Request $request) {
        if ($this->validateEmailGetRequest($request)) {
            return $this->checkDataService->checkEmailSubscription($request);
        }

        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);
    }

    /**
     * @param Request $request
     * @return mixed
     */
    public function checkUniqueId(Request $request)
    {
        if ($this->validateUniqueIdGetRequest($request)) {
            return $this->checkDataService->checkUniqueId($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);

    }

    /**
     * @param $request
     * @return JsonResponse|string
     */
    public function addBlackList($request) {
        if ($this->validateMsisdnGetRequest($request)) {
            return $this->checkDataService->addBlackList($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);
    }

    public function updateClickButton(Request $request) {
        if ($this->validateUpdateClickButtonRequest($request)) {
            return $this->checkDataService->updateClickButton($request);
        }
        return Response::json([
            'status' => 'error',
            'message' => 'Error: incorrect parameters'
        ], 400);
    }

    public function blockNumber(Request $request)
    {
        return $this->checkDataService->blockNumber($request->all());
    }

    /**
     * @param Request $request
     * @return bool
     */
    private function validateMsisdnGetRequest(Request $request): bool
    {
        return (new CheckDataRequest($request))->validateMsisdnGet();
    }

    /**
     * @param Request $request
     * @return bool
     */
    private function validateEmailGetRequest(Request $request): bool
    {
        return (new CheckDataRequest($request))->validateEmailGet();
    }

    /**
     * @param Request $request
     * @return bool
     */
    private function validateUniqueIdGetRequest(Request $request): bool
    {
        return (new CheckDataRequest($request))->validateUniqueIdGet();
    }

    private function validateUpdateClickButtonRequest(Request $request): bool
    {
        return (new CheckDataRequest($request))->validateUpdateClickButtonRequest();
    }

    public function insertEvents(Request $request)
    {
        return $this->checkDataService->insertEvents($request);
    }

}
