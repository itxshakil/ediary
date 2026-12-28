<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class EmailChanged extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public string $newEmail) {}

    public function build(): self
    {
        return $this->subject('Your Ediary email was changed')->markdown('emails.account.email-changed');
    }
}
