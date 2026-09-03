<?php

namespace App\Repositories\Interfaces;

interface UserFlagRepositoryInterface
{
    /**
     * @param $userFlag
     * @return int
     */
    public function addAndGetUserFlag($userFlag): int;

    public function getUserFlagData($uniqueId);

    public function updateUserFlag($userFlagId):void;

    public function getUserFlagIdSub($msisdn, $shortServiceName);
    public function updateUserFlagNoActive($userFlagId, $activeFlag);

}
