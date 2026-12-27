<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

final class AccountDeleted extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function build(): self
    {
        return $this->subject('Your Ediary account was deleted')->markdown('emails.account.deleted');
    }
}
