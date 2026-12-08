<?php

namespace App\Services\Billing\Portal;

use App\Models\Customer;
use App\Settings\GeneralSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Fatura e-postası ya da vergi numarası portaldan değiştiğinde ESKİ adrese giden uyarı. Müşteri hesabını ele geçiren
 * biri bu alanları değiştirirse hesap sahibi fark edebilsin diye gönderilir; yeni değerler e-postada yazılmaz.
 */
final class PortalProfileChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public readonly Customer $customer)
    {
        $this->locale($customer->locale);
        $this->onQueue((string) config('comms.queues.critical'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('site_customer_area.mail.profile_changed.subject', ['brand' => app(GeneralSettings::class)->brand_name]));
    }

    public function content(): Content
    {
        return new Content(markdown: 'billing.mail.profile-changed', with: [
            'brand' => app(GeneralSettings::class)->brand_name,
        ]);
    }
}
