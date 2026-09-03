<?php

namespace App\Repositories\Interfaces;

interface BlackListRepositoryInterface
{
    public function addBlackList($number): void;
    public function blockNumber($number, $blocked, $typeSub);
    public function getBlockNumber($number, $typeSub);
}
