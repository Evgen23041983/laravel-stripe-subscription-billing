<?php

namespace App\Repositories\Interfaces;

interface LumoraDisputeEventRepositoryInterface
{
    /**
     * Appends one immutable event to the dispute-evidence audit trail.
     * Never updated after insert — callers should never try to "correct"
     * a logged event, only log a new one.
     *
     * @param  array{email: string, event_type: string, stripe_customer_id?: ?string, stripe_subscription_id?: ?string, ip?: ?string, payload?: ?array}  $data
     */
    public function logEvent(array $data): int;
}
