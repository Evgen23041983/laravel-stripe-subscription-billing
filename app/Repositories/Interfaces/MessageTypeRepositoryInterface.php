<?php

namespace App\Repositories\Interfaces;

interface MessageTypeRepositoryInterface
{
    /**
     * @param string $type
     * @return int|null
     */
    public function getMessageTypeId(string $type): ?int;
}
