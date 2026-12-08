<?php

namespace App\Services\Accounts\Mail;

use App\Models\CustomerAccount;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Parola belirleme ve sıfırlama bağlantısı. Bağlantı tek kullanımlık bir yetki taşıdığından kuyruk yükü şifrelidir. */
final class PasswordLinkMail extends Mailable implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly CustomerAccount $account, public readonly string $url)
    {
        $this->locale($account->locale);
        $this->onQueue((string) config('comms.queues.critical'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('accounts.mail.password.subject', ['brand' => app(GeneralSettings::class)->brand_name]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'accounts.mail.password', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
            'minutes' => (int) config('auth.passwords.customers.expire'),
        ]);
    }
}
