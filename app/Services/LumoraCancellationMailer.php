<?php

namespace App\Services;

use App\Mail\LumoraCancellationMail;
use App\Repositories\Interfaces\LumoraEmailLogRepositoryInterface;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Stripe\Customer;
use Stripe\Subscription as StripeSubscription;

/**
 * Shared by two trigger points for the same e-mail:
 * - PinSubscribeService::sendCloseSubscriptionRequest() — sends it
 *   immediately, in the same request that cancels the subscription, so the
 *   user isn't waiting on Stripe's customer.subscription.deleted webhook.
 * - ReportService::handleStripeSubscriptionDeleted() — the webhook is kept
 *   as a fallback for cancellations that don't go through our own
 *   close-subscription endpoint (Stripe Dashboard, dunning exhausting
 *   retries, etc).
 *
 * claim()/release() (backed by a unique DB index) make calling this from
 * both places safe — a plain check-then-insert isn't enough here: the
 * immediate send and the webhook fallback can both pass a "has this been
 * sent" SELECT before either finishes its own INSERT, and both did exactly
 * that in production (two identical rows, one second apart) before this
 * was made atomic.
 */
class LumoraCancellationMailer
{
    public function __construct(
        private readonly LumoraEmailLogRepositoryInterface $lumoraEmailLogRepository,
    ) {}

    public function send(string $email, StripeSubscription $subscription): bool
    {
        if (! $this->lumoraEmailLogRepository->claim($email, 'cancellation', $subscription->id)) {
            return false;
        }

        $subscriptionItem = $subscription->items->data[0] ?? null;
        $accessUntil = $subscriptionItem?->current_period_end
            ? date('Y-m-d', $subscriptionItem->current_period_end)
            : ($subscription->ended_at ? date('Y-m-d', $subscription->ended_at) : null);
        // Prefer the name passed live to /close-subscription (freshest —
        // Vasya's account settings page knows it at the moment of
        // cancelling); fall back to whatever name was captured on the
        // Customer at signup (from the affiliate LP) for cancellations that
        // don't carry one (Stripe Dashboard, dunning exhausting retries).
        $userName = $subscription->metadata->user_name
            ?? Customer::retrieve($subscription->customer)->name
            ?? null;

        try {
            Mail::to($email)->send(new LumoraCancellationMail($accessUntil, $userName));
        } catch (\Throwable $e) {
            // \Throwable, not \Exception — an uncaught \Error would leave
            // this claim permanently stuck (nothing else releases it once
            // the unique index is in place).
            Log::channel('notification')->debug('lumora_cancellation_email_error'.PHP_EOL.$e->getMessage());
            $this->lumoraEmailLogRepository->release($email, 'cancellation', $subscription->id);

            return false;
        }

        return true;
    }
}
