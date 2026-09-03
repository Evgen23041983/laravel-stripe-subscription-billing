<?php

namespace App\Repositories;

use App\Repositories\Interfaces\CommandRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CommandRepository implements CommandRepositoryInterface
{
    /**
     * @param string $command
     * @return int|null
     */
    public function  getCommandId(string $command): ?int
    {
        return DB::table('commands')
            ->where('name', '=', $command)
            ->value('id');
    }
}
