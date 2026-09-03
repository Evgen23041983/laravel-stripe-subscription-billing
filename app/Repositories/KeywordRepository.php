<?php

namespace App\Repositories;

use App\Repositories\Interfaces\KeywordRepositoryInterface;
use Illuminate\Support\Facades\DB;

class KeywordRepository implements KeywordRepositoryInterface
{
    /**
     * @return array
     */
    public function  selectKeywordsData(): array
    {
        return DB::table('keywords')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->toArray();
    }
}
