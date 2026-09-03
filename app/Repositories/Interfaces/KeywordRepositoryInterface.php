<?php

namespace App\Repositories\Interfaces;

interface KeywordRepositoryInterface
{
    /**
     * @return array
     */
    public function  selectKeywordsData(): array;
}
