<?php

namespace App\Repositories\Interfaces;

interface PartnerRepositoryInterface
{
    public function findByApiKey(string $apiKey): ?array;

    public function findById(int $id): ?array;

    public function findByPartnerId(string $partnerId, int $pubId): ?array;

    public function create(array $data): int;

    public function updateApiKey(int $id, string $apiKey): void;
}
