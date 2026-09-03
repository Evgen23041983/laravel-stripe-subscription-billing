<?php

namespace App\Console\Commands;

use App\Mail\LumoraWeekTrialMail;
use App\Repositories\Interfaces\LumoraEmailLogRepositoryInterface;
use App\Support\LumoraSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Stripe\Customer;
use Stripe\Stripe;
use Stripe\Subscription;

/**
 * ClickUp task 869e9nrca ("Week Trial" e-mail): sent ~48h before the end of
 * a Lumora subscription's first trial (not every renewal), matching
 * the current 7-day trial (Variant B — see PinSubscribeService::
 * createStripeSubscription). Briefly shortened to a 22h window while the
 * trial itself was temporarily 1 day long for QA testing with real money —
 * a 48h window would never have been reached before that trial already
 * ended. Now that the trial is back to 7 days, restored to 48h. Still runs
 * hourly (see the schedule registered in bootstrap/app.php) rather than
 * back to daily — hourly is strictly more reliable for landing inside any
 * given window, whatever the trial length ends up being later.
 *
 * There's no local table tracking trial end dates (see
 * CheckDataService::getLatestSubscriptionDetails, which reads trial info
 * live from Stripe too), so this pages through every `trialing` Stripe
 * subscription and filters by trial_end + whether it's a Lumora plan
 * (see App\Support\LumoraSubscription for how that's detected).
 */
class SendLumoraTrialEndingEmails extends Command
{
    protected $signature = 'lumora:send-trial-ending-emails';

    protected $description = 'Send the "trial ending in ~48h" e-mail for Lumora trialing subscriptions.';

    public function handle(LumoraEmailLogRepositoryInterface $lumoraEmailLogRepository): int
    {
        Stripe::setApiKey(config('services.stripe.secret'));

        // trial_end falling in this window is ~48h out from "now" — the
        // command runs hourly, so this hour-aligned window covers exactly
        // one run.
        $windowStart = now()->addHours(48)->startOfHour()->timestamp;
        $windowEnd = now()->addHours(49)->startOfHour()->timestamp;

        $sentCount = 0;
        $startingAfter = null;

        do {
            $params = ['status' => 'trialing', 'limit' => 100];
            if ($startingAfter) {
                $params['starting_after'] = $startingAfter;
            }

            $subscriptions = Subscription::all($params);

            foreach ($subscriptions->data as $subscription) {
                if (! LumoraSubscription::isLumora($subscription)) {
                    continue;
                }

                $trialEnd = $subscription->trial_end;
                if (! $trialEnd || $trialEnd < $windowStart || $trialEnd >= $windowEnd) {
                    continue;
                }

                $customer = Customer::retrieve($subscription->customer);
                $email = $customer->email ?? null;

                // Atomic claim (unique DB index) rather than a plain
                // check-then-insert — protects against overlapping runs of
                // this command (e.g. a slow previous run still going when
                // cron fires the next one).
                if (! $email || ! $lumoraEmailLogRepository->claim($email, 'week_trial', $subscription->id)) {
                    continue;
                }

                try {
                    Mail::to($email)->send(new LumoraWeekTrialMail(date('Y-m-d', $trialEnd), $customer->name ?? null));
                } catch (\Throwable $e) {
                    // \Throwable, not \Exception — an uncaught \Error would
                    // leave this claim permanently stuck (nothing else
                    // releases it once the unique index is in place).
                    $this->error("Failed to send week-trial email to {$email}: ".$e->getMessage());
                    $lumoraEmailLogRepository->release($email, 'week_trial', $subscription->id);

                    continue;
                }

                $sentCount++;
            }

            $startingAfter = $subscriptions->has_more ? end($subscriptions->data)->id : null;
        } while ($startingAfter);

        $this->info("Sent {$sentCount} week-trial e-mail(s).");

        return self::SUCCESS;
    }
}
