<?php

namespace App\Repositories\Interfaces;

interface ServiceSetupDataRepositoryInterface
{
    /**
     * @param $businessNumber
     * @param $keyword
     * @return mixed
     */
    public function getServiceSetupData($businessNumber, $keyword): mixed;
}
