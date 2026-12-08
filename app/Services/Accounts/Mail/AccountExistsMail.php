<?php

namespace App\Services\Accounts\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Kayıtlı bir adresle yeniden kayıt denendiğinde yalnız adres sahibine giden bilgi: giriş ve parola bağlantıları. */
final class AccountExistsMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly string $loginUrl, public readonly string $forgotUrl, string $language)
    {
        $this->locale($language);
        $this->onQueue((string) config('comms.queues.critical'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('accounts.mail.exists.subject', ['brand' => app(GeneralSettings::class)->brand_name]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'accounts.mail.exists', with: ['brand' => app(GeneralSettings::class)->brand_name]);
    }
}
