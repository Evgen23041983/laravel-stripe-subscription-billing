<?php

namespace App\Repositories\Interfaces;

interface PartnerSetupRepositoryInterface
{
    /**
     * @param $keyword
     * @return mixed
     */
    public function  selectKeywordsDataPub($keyword): mixed;

    /**
     * @param $keyword
     * @return mixed
     */
    public function  selectKeywordsDataPartner($keyword): mixed;

    /**
     * @param $serviceId
     * @return mixed
     */
    public function  selectBusinessNumber($serviceId): mixed;

}
