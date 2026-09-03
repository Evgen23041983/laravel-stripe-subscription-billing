<?php

namespace App\Repositories\Interfaces;

interface PartnerHashRepositoryInterface
{
    public function findActiveHash(string $hash): ?array;

    public function findById(int $id): ?array;

    public function createHash(array $data): int;

    public function createCompany(string $name): int;
}
