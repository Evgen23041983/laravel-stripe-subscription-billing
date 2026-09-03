<?php

namespace App\Http\Controllers\sub;

use App\Http\Controllers\Controller;
use App\Services\Interfaces\sub_interfaces\SubscribeServiceInterface;
use Illuminate\Http\Request;

class SubscribeController extends Controller
{
    protected SubscribeServiceInterface $SubscribeService;
    public function __construct(SubscribeServiceInterface $SubscribeService)
    {
        $this->SubscribeService = $SubscribeService;
    }
    public function smsDeliveryAction(Request $request){
        $this->SubscribeService->smsDeliveryAction($request);
    }
}
