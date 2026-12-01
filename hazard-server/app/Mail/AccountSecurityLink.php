<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Mail\Mailable;

class AccountSecurityLink extends Mailable
{
    public function __construct(public string $url, private string $purpose, private CarbonInterface $expiresAt) {}

    public function build(): static
    {
        $reset = $this->purpose === 'reset';

        return $this->subject($reset ? 'MuniAlert password recovery' : 'MuniAlert email verification')
            ->view('emails.security-link-html')->text('emails.security-link')->with([
                'title' => $reset ? 'Reset your password' : 'Verify your email',
                'intro' => $reset ? 'Use this link to choose a new password for your MuniAlert account.' : 'Open MuniAlert and select “Verify email” to confirm this address.',
                'action' => $reset ? 'Reset password' : 'Verify email address',
                'replacement' => $reset ? 'For a new link, select “Forgot your password?” on the sign-in screen.' : 'For a new link, sign in and open the account security section in Settings.',
                'authenticatorNote' => $reset ? 'Administrators will still use their authenticator at sign-in.' : null,
                'expiry' => $this->expiresAt->copy()->setTimezone('Asia/Manila')->format('M j, Y, g:i A').' PHT',
            ]);
    }
}
