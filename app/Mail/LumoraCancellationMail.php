<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a Lumora subscription is cancelled (via
 * PinSubscribeService::sendCloseSubscriptionRequest, the Stripe Dashboard,
 * or any other path that ends in the customer.subscription.deleted webhook —
 * see ReportService::handleStripeSubscriptionDeleted).
 *
 * Deliberately NOT ShouldQueue (matches WelcomeMail's precedent): Laravel's
 * Mailer auto-queues instead of sending whenever a Mailable implements
 * ShouldQueue, and there's no confirmed queue worker running in production
 * (no Procfile/supervisor/Docker config for one) — a queued Mailable here
 * would just sit unsent in the `jobs` table forever. Confirmed as the
 * actual cause of a real missed welcome e-mail on 2026-07-28.
 */
class LumoraCancellationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $accessUntil = null, public ?string $userName = null) {}

    public function build(): self
    {
        return $this
            ->subject('Your subscription is scheduled for cancellation')
            ->view('emails.lumora.cancellation')
            ->with(['accessUntil' => $this->accessUntil, 'userName' => $this->userName]);
    }
}
