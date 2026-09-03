<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Sent ~48h before the end of a Lumora trial's FIRST trial period (not
 * every renewal), matching the current 7-day trial (Variant B) — see
 * App\Console\Commands\SendLumoraTrialEndingEmails, run hourly.
 *
 * Deliberately NOT ShouldQueue — see LumoraCancellationMail for why.
 */
class LumoraWeekTrialMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $renewalDate, public ?string $userName = null) {}

    public function build(): self
    {
        return $this
            ->subject('Your premium journey continues')
            ->view('emails.lumora.week-trial')
            ->with(['renewalDate' => $this->renewalDate, 'userName' => $this->userName]);
    }
}
