<?php

namespace App\Http\Controllers;

use App\Services\Interfaces\SubscribeWAPServiceInterface;
use Illuminate\Http\Request;

class SubscribeWAPController extends Controller
{
    protected SubscribeWAPServiceInterface $subscribeWAPService;
    public function __construct(SubscribeWAPServiceInterface $subscribeWAPService)
    {
        $this->subscribeWAPService = $subscribeWAPService;
    }
    public function addNumber(Request $request){
        $this->subscribeWAPService->addNumber($request);
    }
}
