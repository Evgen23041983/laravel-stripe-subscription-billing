<?php

namespace App\Repositories\Interfaces;

interface LumoraApiKeyRepositoryInterface
{
    /**
     * @return string[] active plaintext keys for this partner (may be
     *                  more than one during a rotation overlap window)
     */
    public function getActiveKeys(string $partner): array;

    public function touchLastUsed(string $partner, string $apiKey): void;
}
