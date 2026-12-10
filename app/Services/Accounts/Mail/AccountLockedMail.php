<?php

namespace App\Services\Accounts\Mail;

use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Hatalı girişler yüzünden müşteri hesabı geçici kilitlendiğinde yalnız hesap sahibine giden bilgi ve parola sıfırlama bağlantısı. */
final class AccountLockedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly int $minutes, public readonly string $forgotUrl, string $language)
    {
        $this->locale($language);
        $this->onQueue((string) config('comms.queues.critical'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('accounts.mail.locked.subject', ['brand' => app(GeneralSettings::class)->brand_name]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'accounts.mail.locked', with: ['brand' => app(GeneralSettings::class)->brand_name]);
    }
}
