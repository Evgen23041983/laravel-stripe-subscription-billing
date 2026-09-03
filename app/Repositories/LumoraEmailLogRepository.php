<?php

namespace App\Repositories;

use App\Repositories\Interfaces\LumoraEmailLogRepositoryInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class LumoraEmailLogRepository implements LumoraEmailLogRepositoryInterface
{
    public function claim(string $email, string $type, ?string $stripeSubscriptionId = null): bool
    {
        try {
            DB::table('lumora_email_log')->insert([
                'email' => $email,
                'type' => $type,
                'stripe_subscription_id' => $stripeSubscriptionId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return true;
        } catch (QueryException $e) {
            if ($this->isDuplicateKeyViolation($e)) {
                return false;
            }

            throw $e;
        }
    }

    public function release(string $email, string $type, ?string $stripeSubscriptionId = null): void
    {
        $query = DB::table('lumora_email_log')
            ->where('email', '=', $email)
            ->where('type', '=', $type);

        if ($stripeSubscriptionId !== null) {
            $query->where('stripe_subscription_id', '=', $stripeSubscriptionId);
        } else {
            $query->whereNull('stripe_subscription_id');
        }

        $query->delete();
    }

    /**
     * MySQL reports duplicate-key violations as SQLSTATE 23000 (driver code
     * 1062); SQLite's message says "UNIQUE constraint failed" — checking
     * both covers production (MySQL) and local/test runs (SQLite).
     */
    private function isDuplicateKeyViolation(QueryException $e): bool
    {
        return $e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE constraint failed');
    }
}
