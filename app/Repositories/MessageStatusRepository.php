<?php

namespace App\Repositories;

use App\Repositories\Interfaces\MessageStatusRepositoryInterface;
use Illuminate\Support\Facades\DB;

class MessageStatusRepository implements MessageStatusRepositoryInterface
{
    /**
     * @param $status
     * @return int
     */
    public function getMesaageStatus($status): int
    {
        return DB::table('message_statuses')
            ->where('status', '=', $status)
            ->value('id');
    }

    public function getMesaageStatusSub($status)
    {
        return DB::table('message_statuses_sub')
            ->where('status', '=', $status)
            ->value('id');
    }

    public function getMessageStatusSub($status): int
    {
        return DB::table('message_statuses')
            ->where('status', '=', $status)
            ->value('id');
    }
}
