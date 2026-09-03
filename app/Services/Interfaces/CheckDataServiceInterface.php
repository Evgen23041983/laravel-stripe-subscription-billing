<?php

namespace App\Services\Interfaces;

interface CheckDataServiceInterface
{
    public function checkUniqueId($uniqueId);
    public function blockNumber($request);
}
