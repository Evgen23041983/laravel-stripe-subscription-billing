<?php

namespace App\Repositories\Interfaces;

interface UserAgentRepositoryInterface
{
    public function addUserAgent(array $userAgent): int;
}
