<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class PasskeyAdded extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public string $name) {}

    public function build(): self
    {
        return $this->subject('A passkey was added to your Ediary account')->markdown('emails.account.passkey-added');
    }
}
