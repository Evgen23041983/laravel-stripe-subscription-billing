<?php

namespace App\Services\Interfaces\sub_interfaces;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface PinSubscribeServiceInterface
{
    public function sendCloseSubscriptionRequest(Request $request): JsonResponse;

    public function addEmailLumora(Request $request): JsonResponse;

    public function getLumoraEmail(Request $request): JsonResponse;
}
