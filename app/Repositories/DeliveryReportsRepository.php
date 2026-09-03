<?php

namespace App\Repositories;

use App\Repositories\Interfaces\DeliveryReportsRepositoryInterface;
use Illuminate\Support\Facades\DB;

class DeliveryReportsRepository implements DeliveryReportsRepositoryInterface
{

    /**
     * @param $command
     * @param $messageId
     * @param $msisdn
     * @param $sessionId
     * @param $messageRef
     * @param $businessNumber
     * @param $messageStatus
     * @param $messageStatusText
     * @param $time
     */
    public function addDeliveryReports($command, $messageId, $msisdn, $sessionId, $messageRef, $businessNumber, $messageStatus, $messageStatusText, $time)
    {
        DB::table('delivery_reports_ot')->insert([
            'command' => $command,
            'message_id' => $messageId,
            'msisdn' => $msisdn,
            'session_id' => $sessionId,
            'message_ref' => $messageRef,
            'business_number' => $businessNumber,
            'message_status' => $messageStatus,
            'message_status_text' => $messageStatusText,
            'time' => $time,
        ]);
    }
    /**
     * @param $command
     * @param $messageId
     * @param $msisdn
     * @param $sessionId
     * @param $messageRef
     * @param $businessNumber
     * @param $messageStatus
     * @param $messageStatusText
     * @param $time
     * @return void
     */
    public function addDeliveryReportsSbs($command, $messageId, $msisdn, $sessionId, $messageRef, $businessNumber, $messageStatus, $messageStatusText, $time)
    {
        DB::table('delivery_reports_sbs')->insert([
            'command' => $command,
            'message_id' => $messageId,
            'msisdn' => $msisdn,
            'session_id' => $sessionId,
            'message_ref' => $messageRef,
            'business_number' => $businessNumber,
            'message_status' => $messageStatus,
            'message_status_text' => $messageStatusText,
            'time' => $time,
        ]);
    }
}
