<?php

namespace App\Console\Commands;

use App\Mail\LumoraWelcomeFullAccessMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Stripe\Customer;
use Stripe\Stripe;
use Stripe\Subscription;

/**
 * One-off manual resend for the Lumora welcome e-mail, for payments
 * that went through before two bugs were fixed on 2026-07-28:
 * 1. Invoice->subscription being empty in this Stripe API version (moved
 *    to Invoice->parent->subscription_details->subscription).
 * 2. LumoraWelcomeFullAccessMail implementing ShouldQueue with no
 *    queue worker running in production, so it never actually sent.
 *
 * Usage: php artisan lumora:resend-welcome-email user@example.com
 */
class ResendLumoraWelcomeEmail extends Command
{
    protected $signature = 'lumora:resend-welcome-email {email}';

    protected $description = 'Manually (re)send the Lumora welcome e-mail for a given customer email.';

    public function handle(): int
    {
        $email = $this->argument('email');

        Stripe::setApiKey(config('services.stripe.secret'));

        $customer = Customer::all(['email' => $email, 'limit' => 1])->first();
        if (! $customer) {
            $this->error("No Stripe customer found for {$email}.");

            return self::FAILURE;
        }

        $subscription = Subscription::all(['customer' => $customer->id, 'limit' => 1])->first();
        if (! $subscription) {
            $this->error("No Stripe subscription found for {$email}.");

            return self::FAILURE;
        }

        $subscriptionItem = $subscription->items->data[0] ?? null;
        $nextBillingDate = $subscriptionItem?->current_period_end
            ? date('m.d.Y', $subscriptionItem->current_period_end)
            : 'your next billing date';
        $amount = $subscriptionItem?->price?->unit_amount
            ? $subscriptionItem->price->unit_amount / 100
            : 20.0;

        Mail::to($email)->send(new LumoraWelcomeFullAccessMail(
            'https://lumora.example/?email='.urlencode($email),
            'Lumora Monthly',
            $nextBillingDate,
            $amount,
        ));

        $this->info("Welcome e-mail sent to {$email} (subscription {$subscription->id}, status {$subscription->status}).");

        return self::SUCCESS;
    }
}
