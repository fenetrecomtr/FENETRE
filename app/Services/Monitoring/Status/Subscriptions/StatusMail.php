<?php

namespace App\Services\Monitoring\Status\Subscriptions;

use App\Models\Monitoring\ComponentSubscriber;
use App\Services\Monitoring\Status\Data\IncidentView;
use App\Services\Monitoring\Status\Data\MaintenanceView;
use App\Services\Monitoring\Status\StatusSnapshotBuilder;
use App\Support\Ops\ConfiguredUrl;
use App\Support\Seo\SiteIdentity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\View;

/**
 * Durum sayfası aboneliği iletileri: onay isteği ve olay/bakım bildirimleri. İçerik alıcının dilinde, yayımlanmış
 * (halka açık) veriden üretilir; hiçbir iletide kurulum ya da müşteri bilgisi bulunmaz. Her bildirimde tek tıkla
 * çıkış bağlantısı ve `List-Unsubscribe` başlıkları vardır.
 */
final class StatusMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** `site-mail` görünüm ad alanı: site e-postalarıyla ortak temayı (`theme.css`) Markdown oluşturucuya tanıtır. */
    private const THEME_NAMESPACE = 'site-mail';

    /** Markdown e-posta teması: tasarım sistemi token'larının e-posta karşılığı (site e-postalarıyla aynı görünüm). */
    public $theme = self::THEME_NAMESPACE.'::theme';

    public const CONFIRM = 'confirm';

    public const INCIDENT_PUBLISHED = 'incident_published';

    public const INCIDENT_UPDATE = 'incident_update';

    public const INCIDENT_RESOLVED = 'incident_resolved';

    public const MAINTENANCE = 'maintenance';

    /** Gönderim anında çözülen konu görünümleri (aynı işçi çalışmasında içerik ve denetim için bir kez okunur). */
    private ?IncidentView $incidentView = null;

    private ?MaintenanceView $maintenanceView = null;

    public function __construct(
        public readonly ComponentSubscriber $subscriber,
        public readonly string $kind,
        public readonly ?string $subjectId = null,
    ) {
        $this->onQueue((string) config('monitoring.queues.notify'));
        $this->locale($subscriber->locale);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('monitoring_status.mail.subject.'.$this->kind, ['site' => app(SiteIdentity::class)->name()]));
    }

    /**
     * Konusu artık yayında olmayan (geri çekilmiş olay, iptal edilmiş bakım) ya da aboneliği sonradan iptal edilmiş
     * ileti gönderilmez: içeriksiz ileti göndermek ya da çıkmış aboneye yazmak yerine sessizce vazgeçilir.
     * Kuyruk işçisi iletiyi göndermeden hemen önce bu denetimi çalıştırır.
     */
    public function send($mailer)
    {
        if (! $this->stillDeliverable()) {
            return null;
        }

        return parent::send($mailer);
    }

    public function content(): Content
    {
        // Tema yolu çalışma anında tanıtılır: kuyruk işçisi sınıfı yeniden kurar, kurucu çalışmaz.
        View::addNamespace(self::THEME_NAMESPACE, resource_path('views/site/mail'));

        $subscriptions = app(SubscriptionService::class);
        $locale = $this->subscriber->locale;
        $incident = $this->incident();
        $maintenance = $this->maintenance();

        $identity = app(SiteIdentity::class);

        $data = [
            'kind' => $this->kind,
            'site' => $identity->name(),
            'home' => $identity->url(),
            'year' => now()->year,
            'incident' => $incident,
            'maintenance' => $maintenance,
            'statusUrl' => ConfiguredUrl::make(fn (): string => route('status.show', ['lang' => $locale])),
            'incidentUrl' => $incident === null ? null : ConfiguredUrl::make(fn (): string => route('status.incident', ['incident' => $incident->id, 'lang' => $locale])),
            'confirmUrl' => $this->kind === self::CONFIRM ? $subscriptions->confirmUrl($this->subscriber) : null,
            'unsubscribeUrl' => $subscriptions->unsubscribeUrl($this->subscriber),
        ];

        return new Content(markdown: 'status.mail.notice', text: 'status.mail.notice-text', with: $data);
    }

    /** RFC 8058 tek tıkla çıkış: gönderim istemcileri bağlantıyı kullanıcıya hazır sunar. */
    public function headers(): Headers
    {
        $url = app(SubscriptionService::class)->unsubscribeUrl($this->subscriber);

        return new Headers(text: [
            'List-Unsubscribe' => '<'.$url.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ]);
    }

    /** Gönderim anında hâlâ geçerli mi: onay iletisi her zaman; bildirimler yalnız onaylı abone ve yayındaki konu için. */
    private function stillDeliverable(): bool
    {
        if ($this->kind === self::CONFIRM) {
            return true;
        }

        $current = ComponentSubscriber::query()->whereKey($this->subscriber->getKey())->first();

        if ($current === null || $current->status !== SubscriberStatus::Confirmed) {
            return false;
        }

        return $this->kind === self::MAINTENANCE ? $this->maintenance() !== null : $this->incident() !== null;
    }

    private function incident(): ?IncidentView
    {
        if ($this->subjectId === null || ! str_starts_with($this->kind, 'incident')) {
            return null;
        }

        return $this->incidentView ??= app(StatusSnapshotBuilder::class)->incident($this->subjectId, $this->subscriber->locale);
    }

    private function maintenance(): ?MaintenanceView
    {
        if ($this->subjectId === null || $this->kind !== self::MAINTENANCE) {
            return null;
        }

        return $this->maintenanceView ??= app(StatusSnapshotBuilder::class)->maintenanceNotice($this->subjectId, $this->subscriber->locale);
    }
}
