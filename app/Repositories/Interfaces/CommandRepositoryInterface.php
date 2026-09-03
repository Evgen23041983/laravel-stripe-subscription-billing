<?php

namespace App\Repositories\Interfaces;

interface CommandRepositoryInterface
{
    /**
     * @param string $command
     * @return int|null
     */
    public function getCommandId(string $command): ?int;
}
