<?php

namespace App\Repositories\Interfaces;

interface CampaignRepositoryInterface
{
    public function createCampaign(array $data): int;
}
