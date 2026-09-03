<?php

namespace App\Repositories\Interfaces;

interface LumoraEmailLogRepositoryInterface
{
    /**
     * Atomically claims the (email, type, stripeSubscriptionId) slot —
     * returns true if this call claimed it (caller should proceed to send),
     * false if it was already claimed by someone else (caller should skip).
     * Relies on a unique DB index, not a separate check-then-insert, since
     * two concurrent triggers for the same e-mail (e.g. /close-subscription
     * sending immediately + the webhook fallback arriving moments later)
     * would otherwise both pass a plain "has this been sent" SELECT before
     * either finished its INSERT.
     */
    public function claim(string $email, string $type, ?string $stripeSubscriptionId = null): bool;

    /**
     * Releases a claim after the actual send failed, so a later retry isn't
     * permanently blocked by a claim for a send that never happened.
     */
    public function release(string $email, string $type, ?string $stripeSubscriptionId = null): void;
}
