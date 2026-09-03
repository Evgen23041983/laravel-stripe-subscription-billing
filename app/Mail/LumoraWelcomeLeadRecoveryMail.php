<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent when a lead went through the affiliate funnel and gave their email
 * (confirm-email-generation / addEmailLumora) but never completed
 * payment — e.g. closed the lumora.com payment page. Dispatched with a
 * delay from PinSubscribeService::addEmailLumora(); see
 * App\Jobs\SendLumoraLeadRecoveryEmailJob for the "did they actually
 * pay in the meantime" check.
 *
 * Deliberately NOT ShouldQueue — see LumoraCancellationMail for why.
 * By the time this is built, SendLumoraLeadRecoveryEmailJob (a real
 * queued+delayed job) has already run, so this send() call itself must
 * still happen synchronously — it does NOT need to queue again.
 */
class LumoraWelcomeLeadRecoveryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?string $userName = null) {}

    public function build(): self
    {
        return $this
            ->subject('Explore your personalized cosmic dashboard')
            ->view('emails.lumora.welcome-lead-recovery')
            ->with(['userName' => $this->userName]);
    }
}
