<?php

namespace App\Http\Controllers\sub;

use App\Enums\StatusEnum;
use App\Http\Controllers\Controller;
use App\Http\Requests\AddNumber;
use App\Http\Requests\AddPin;
use App\Library\TMTAPI;
use App\Services\Interfaces\sub_interfaces\PinSubscribeServiceInterface;
use Illuminate\Http\Request;

class PinSubscribeController extends Controller
{
    protected PinSubscribeServiceInterface $pinSubscribeService;

    public function __construct(PinSubscribeServiceInterface $pinSubscribeService)
    {
        $this->pinSubscribeService = $pinSubscribeService;
    }

    public function addEmail(Request $request, TMTAPI $TMTAPI)
    {
        $validator = new AddNumber($request);

        if ($validator->validateGet()) {
            return $this->pinSubscribeService->addNumber($request, $TMTAPI);
        }

        return response()->json([
            'status' => 400,
            'sendDataResult' => [
                'status' => StatusEnum::ERROR->value,
                'statusText' => $validator->errorMessage,
            ],
            'serviceConfiguration' => [
                'status' => StatusEnum::SERVICE_NOT_FOUND->value,
                'statusText' => StatusEnum::SERVICE_NOT_FOUND->text(),
            ],
        ], 400);
    }

    public function closeSubscription(Request $request)
    {
        $this->pinSubscribeService->closeSubscription($request);
    }

    public function closeSubscription2()
    {
        $this->pinSubscribeService->closeSubscription2();
    }

    public function checkPin(Request $request)
    {
        $validator = new AddPin($request);

        if ($validator->validateGet()) {
            return $this->pinSubscribeService->checkPin($request);
        }

        return response()->json([
            'status' => 'error',
            'error' => $validator->errorMessage,
        ], $validator->errorCode);
    }

    /**
     * @return bool
     */
    private function validateGetNumberRequest(Request $request)
    {
        return (new AddNumber($request))->validateGet();
    }

    private function validateGetPinRequest(Request $request): bool
    {
        return (new AddPin($request))->validateGet();
    }

    public function sendCloseSubscriptionRequest(Request $request)
    {
        return $this->pinSubscribeService->sendCloseSubscriptionRequest($request);
    }

    public function addEmailLumora(Request $request)
    {
        return $this->pinSubscribeService->addEmailLumora($request);
    }

    public function getLumoraEmail(Request $request)
    {
        return $this->pinSubscribeService->getLumoraEmail($request);
    }

    public function antifraudGetJs(Request $request)
    {
        return $this->pinSubscribeService->antifraudGetJs($request);
    }
}
