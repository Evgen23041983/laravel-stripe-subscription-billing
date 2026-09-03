<?php

namespace App\Repositories;

use App\Repositories\Interfaces\MessageTypeRepositoryInterface;
use Illuminate\Support\Facades\DB;

class MessageTypeRepository implements MessageTypeRepositoryInterface
{
    /**
     * @param string $type
     * @return int|null
     */
    public function getMessageTypeId(string $type = 'content'): ?int
    {
        return DB::table('message_types')
            ->where('message_types.name', '=', $type)
            ->value('id');
    }
}
