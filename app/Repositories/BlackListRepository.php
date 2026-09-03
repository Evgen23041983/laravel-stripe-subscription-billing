<?php

namespace App\Repositories;

use App\Repositories\Interfaces\BlackListRepositoryInterface;
use Illuminate\Support\Facades\DB;

class BlackListRepository implements BlackListRepositoryInterface
{
    public function addBlackList($number): void
    {
        DB::table('blacklisted_numbers')->insert([
            'msisdn' => $number,
        ]);
    }

    public function getBlackList($number): ?array
    {
        return
            DB::table('blacklisted_numbers')
                ->where('blacklisted_numbers.msisdn', '=', $number)
                ->get()
                ->map(function ($item) {
                    return json_decode(json_encode($item), true);
                })
                ->last();
    }

    public function blockNumber($number, $blocked, $typeSub)
    {
        $existingRecord = DB::table('blacklisted_numbers')
            ->where('msisdn', $number)
            ->where('billing_type', $typeSub)
            ->select('msisdn')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();

        if (isset($existingRecord['msisdn'])) {
            // Якщо запис існує - оновлюємо його
            DB::table('blacklisted_numbers')
                ->where('msisdn', $number)
                ->where('billing_type', $typeSub)
                ->update([
                    'msisdn' => $number,
                    'is_blocked' => $blocked,
                    'billing_type' => $typeSub,
                    'updated_at' => now(),
                ]);
        } else {
            // Якщо запису немає - створюємо новий
            DB::table('blacklisted_numbers')->insert([
                'msisdn' => $number,
                'is_blocked' => $blocked,
                'billing_type' => $typeSub,
                'created_at' => now(),
            ]);
        }

        return DB::table('blacklisted_numbers')
            ->where('msisdn', $number)
            ->where('billing_type', $typeSub)
            ->select('is_blocked','billing_type')
            ->get()
            ->map(function ($item) {
                return json_decode(json_encode($item), true);
            })
            ->last();
    }

    public function getBlockNumber($number, $typeSub)
    {
        $res = DB::table('blacklisted_numbers')
            ->where('msisdn', $number)
            ->where('billing_type', $typeSub)
            ->value('is_blocked');

        return $res ?? null;
    }

}
