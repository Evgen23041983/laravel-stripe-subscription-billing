<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent right after the first successful Stripe payment for a Lumora
 * subscription — see ReportService::handleStripeInvoiceFirstPayment().
 *
 * $loginUrl carries the user's email as a query param so it can be
 * prefilled on the lumora.example login/registration screen.
 *
 * Deliberately NOT ShouldQueue — see LumoraCancellationMail for why.
 */
class LumoraWelcomeFullAccessMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $loginUrl,
        public string $planName,
        public string $nextBillingDate,
        public float $amount,
        public ?string $userName = null,
    ) {}

    public function build(): self
    {
        return $this
            ->subject('Your Lumora account is ready!')
            ->view('emails.lumora.welcome-full-access')
            ->with([
                'loginUrl' => $this->loginUrl,
                'planName' => $this->planName,
                'nextBillingDate' => $this->nextBillingDate,
                'amount' => $this->amount,
                'userName' => $this->userName,
            ]);
    }
}
