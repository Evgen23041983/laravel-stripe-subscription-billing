<?php

namespace App\Repositories\Interfaces;

interface OperatorRepositoryInterface
{




    public function  selectOperatorsData(): ?array;

    public function getOperatorTypeId($sessionId);

    public function getOrCreateStripeOperatorId(): int;


}
