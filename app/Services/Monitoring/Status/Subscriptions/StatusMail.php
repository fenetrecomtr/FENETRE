<?php

namespace App\Services\Monitoring\Status\Subscriptions;

use App\Models\Monitoring\ComponentSubscriber;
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

    public function content(): Content
    {
        // Tema yolu çalışma anında tanıtılır: kuyruk işçisi sınıfı yeniden kurar, kurucu çalışmaz.
        View::addNamespace(self::THEME_NAMESPACE, resource_path('views/site/mail'));

        $subscriptions = app(SubscriptionService::class);
        $locale = $this->subscriber->locale;
        $snapshot = app(StatusSnapshotBuilder::class);

        $incident = $this->subjectId !== null && str_starts_with($this->kind, 'incident') ? $snapshot->incident($this->subjectId, $locale) : null;
        $maintenance = $this->kind === self::MAINTENANCE ? $this->maintenance($snapshot, $locale) : null;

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

    private function maintenance(StatusSnapshotBuilder $snapshot, string $locale): ?MaintenanceView
    {
        return collect($snapshot->build($locale)->maintenance)->first(fn (MaintenanceView $view): bool => $view->id === $this->subjectId);
    }
}
