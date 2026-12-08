<?php

namespace App\Services\Accounts;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;

/** Hesap iletilerinin tek çıkışı: adres başına saatlik kota dolduğunda sessizce gönderilmez (posta bombardımanı olmaz). */
final class AccountMailer
{
    public function __construct(private readonly AccountThrottle $throttle) {}

    public function send(string $email, Mailable $mail): void
    {
        if ($this->throttle->allowsMail($email)) {
            Mail::to($email)->queue($mail);
        }
    }
}
