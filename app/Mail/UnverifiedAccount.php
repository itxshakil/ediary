<?php

declare(strict_types=1);

namespace App\Mail;

use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

/**
 * Asks someone who never confirmed their address whether they still want the account.
 */
final class UnverifiedAccount extends Mailable implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    private const int LINK_WORKS_FOR_DAYS = 30;

    public function __construct(public User $user) {}

    public function build(): self
    {
        return $this->subject('Do you still want your Ediary account?')->markdown('emails.account.unverified', [
            'days' => self::LINK_WORKS_FOR_DAYS,
            'url' => URL::temporarySignedRoute('verification.verify', now()->addDays(self::LINK_WORKS_FOR_DAYS), [
                'id' => $this->user->id,
                'hash' => sha1($this->user->getEmailForVerification()),
            ]),
        ]);
    }
}
