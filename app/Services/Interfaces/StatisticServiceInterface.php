<?php

namespace App\Services\Interfaces;

interface StatisticServiceInterface
{
    /**
     * @param $request
     * @return false|string
     */
    public function getRawDataAPI($request): false|string;
    public function checkApiNumber($request);
}
