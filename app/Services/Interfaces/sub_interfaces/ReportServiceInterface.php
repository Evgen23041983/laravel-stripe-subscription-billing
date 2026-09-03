<?php

namespace App\Services\Interfaces\sub_interfaces;

interface ReportServiceInterface
{
    /**
     * @param $request
     * @return string|\Illuminate\Http\JsonResponse
     */
    public function notification($request): string|\Illuminate\Http\JsonResponse;
}
