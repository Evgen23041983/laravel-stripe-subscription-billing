<?php

namespace App\Repositories;

use App\Repositories\Interfaces\SessionClickIdRepositoryInterface;
use Illuminate\Support\Facades\DB;

class SessionClickIdRepository implements SessionClickIdRepositoryInterface
{
    public function createSessionClickId($sessionId, $description, $clickId, $email, $userIp, $service, $emailHash = null, $name = null, $plan = null, $hash=null, $total=null): int
    {
        return DB::table('session_click_ids')->insert([
            'session_id' => $sessionId,
            'description' => $description,
            'click_id' => $clickId,
            'email' => $email,
            'user_ip' => $userIp,
            'service' => $service,
            'time' => date('Y-m-d H:i:s'),
            'email_hash' => $emailHash,
            'name' => $name,
            'plan' => $plan,
            'hash' => $hash,
            'total' => $total

        ]);
    }

    public function getByEmailHash(string $emailHash): ?array
    {
        return DB::table('session_click_ids')
            ->where('email_hash', '=', $emailHash)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    public function getByEmail(string $email): ?array
    {
        return DB::table('session_click_ids')
            ->where('email', '=', $email)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    /**
     * Все вводы этого email в session_click_ids (в отличие от getByEmail(),
     * который отдаёт только последнюю запись) — нужно, чтобы по каждому
     * hash'у лида поднять свой lp_url, а не только последний.
     */
    public function getAllByEmail(string $email): array
    {
        return DB::table('session_click_ids')
            ->where('email', '=', $email)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->all();
    }

    public function updateDescriptionPinById($id, $descriptionPin): int
    {
        return DB::table('session_click_ids')
            ->where('id', '=', $id)
            ->update([
                'description_pin' => $descriptionPin,
            ]);
    }

    public function getCorClickId($sessionId): ?string
    {
        return DB::table('session_click_ids')
            ->where('session_id', '=', $sessionId)
            ->latest('time')
            ->value('click_id');
    }

    public function getCorClickIdData($msisdn)
    {
        return DB::table('session_click_ids')
            ->where('msisdn', '=', $msisdn)
            ->latest('id')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->first();
    }

    public function getSessionIdByMsisdn($msisdn): mixed
    {
        return DB::table('session_click_ids')
            ->where('msisdn', '=', $msisdn)
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();
    }

    public function getMsisdnBySessionId($sessionId)
    {
        return DB::table('session_click_ids')
            ->select('msisdn')
            ->where('session_id', '=', $sessionId)
            ->value('msisdn');
    }

    public function updatePin($pin, $msisdn, $description, $disable_postback): int
    {
        return DB::table('session_click_ids')
            ->where('session_click_ids.msisdn', '=', $msisdn)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->update([
                'session_click_ids.pin' => $pin,
                'session_click_ids.description_pin' => $description,
                'session_click_ids.disable_postback' => $disable_postback,
            ]);
    }
}
