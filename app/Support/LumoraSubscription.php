<?php

namespace App\Support;

use Stripe\Subscription;

/**
 * Detects whether a Stripe subscription belongs to Lumora.
 *
 * Not just metadata->service (the tag set in
 * PinSubscribeService::createStripeSubscription) — a real payment on
 * 2026-07-28 showed subscriptions can arrive with a different metadata
 * shape entirely (e.g. from a Stripe Payment Link/Checkout configured
 * outside our own API flow: {"ab_variant":"A","project":"lumora"}).
 * The Lumora A/B/C Payment Links' subscription_data.metadata is actually
 * empty, so price_id matching is the only way those get recognized at all.
 * So this also matches on price_id/price_id_premium — 'trial' and
 * 'premium' plans can point at different Stripe prices (see
 * PinSubscribeService::createStripeSubscription), both still Lumora.
 */
class LumoraSubscription
{
    public static function isLumora(Subscription $subscription): bool
    {
        if (($subscription->metadata->service ?? null) === 'lumora') {
            return true;
        }

        if (($subscription->metadata->project ?? null) === 'lumora') {
            return true;
        }

        $lumoraPriceIds = array_filter([
            config('services.stripe.price_id'),
            config('services.stripe.price_id_premium'),
        ]);
        foreach ($subscription->items->data as $item) {
            if (in_array($item->price->id ?? null, $lumoraPriceIds, true)) {
                return true;
            }
        }

        return false;
    }
}
