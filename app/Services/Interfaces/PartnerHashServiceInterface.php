<?php

namespace App\Services\Interfaces;

use Illuminate\Http\JsonResponse;

interface PartnerHashServiceInterface
{

    public function createApi($request): JsonResponse;
}
