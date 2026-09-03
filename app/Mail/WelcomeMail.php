<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent to a user right after their Stripe subscription is created.
 * Placeholder content — final branded copy/design is pending
 * ClickUp task https://app.clickup.com/t/20457263/869cn0zfp (status: on hold).
 */
class WelcomeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ?array $partnerData = null) {}

    public function build(): self
    {
        return $this
            ->subject('Welcome!')
            ->view('emails.welcome')
            ->with(['partnerData' => $this->partnerData]);
    }
}
