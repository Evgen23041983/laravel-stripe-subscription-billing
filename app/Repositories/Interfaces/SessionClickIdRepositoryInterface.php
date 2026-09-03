<?php

namespace App\Repositories\Interfaces;

interface SessionClickIdRepositoryInterface
{
    public function getByEmailHash(string $emailHash): ?array;

    public function getByEmail(string $email): ?array;

    public function getAllByEmail(string $email): array;

    public function updateDescriptionPinById($id, $descriptionPin): int;
}
