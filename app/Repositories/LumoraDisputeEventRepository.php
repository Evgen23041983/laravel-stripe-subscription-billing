<?php

namespace App\Repositories;

use App\Repositories\Interfaces\LumoraDisputeEventRepositoryInterface;
use Illuminate\Support\Facades\DB;

class LumoraDisputeEventRepository implements LumoraDisputeEventRepositoryInterface
{
    public function logEvent(array $data): int
    {
        return DB::table('lumora_dispute_events')->insertGetId([
            'email' => $data['email'],
            'event_type' => $data['event_type'],
            'stripe_customer_id' => $data['stripe_customer_id'] ?? null,
            'stripe_subscription_id' => $data['stripe_subscription_id'] ?? null,
            'ip' => $data['ip'] ?? null,
            'payload' => isset($data['payload']) ? json_encode($data['payload']) : null,
            'created_at' => now(),
        ]);
    }
}
