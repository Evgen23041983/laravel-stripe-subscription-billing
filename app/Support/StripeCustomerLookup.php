<?php

namespace App\Support;

use Stripe\Customer;

/**
 * Looks up a Stripe Customer by email — the same
 * Customer::all(['email' => ..., 'limit' => 1])->first() lookup was
 * previously duplicated across PinSubscribeService and
 * SendLumoraLeadRecoveryEmailJob. Callers are still responsible for
 * Stripe::setApiKey() beforehand, same as before this was extracted.
 */
class StripeCustomerLookup
{
    public static function findByEmail(string $email): ?Customer
    {
        return Customer::all(['email' => $email, 'limit' => 1])->first();
    }
}
