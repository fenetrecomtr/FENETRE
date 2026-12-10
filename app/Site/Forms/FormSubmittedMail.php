<?php

namespace App\Site\Forms;

use App\Filament\Resources\Cms\Forms\FormSubmissionResource;
use App\Models\Cms\FormSubmission;
use App\Settings\GeneralSettings;
use App\Site\Routing\SiteUrlPolicy;
use App\Support\Seo\SiteIdentity;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\View;

/**
 * Yeni site formu kaydını ilgililere bildiren iç e-posta. Kuyruğa kişisel veri yazılmaz: yalnız kaydın kimliği
 * taşınır, içerik gönderim anında şifreli kayıttan okunur. E-posta, ziyaretçinin adresine DEĞİL, ayarlardaki
 * alıcılara gider; yanıt adresi olarak gönderenin e-postası konur.
 *
 * İçerik Markdown bileşenleriyle kurulur (`resources/views/site/mail`), düz metin karşılığı ayrı şablondur. Ziyaretçiden gelen
 * her değer `escapeMarkdown()` ile kaçışlanır: e-postada biçimlendirme, bağlantı ya da HTML olarak yorumlanamaz.
 * Alıcılar şirket çalışanıdır; dil ana dildir (ziyaretçinin dili değil, kaydın dili satır olarak gösterilir).
 */
final class FormSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** `site-mail` görünüm ad alanı: temayı (`theme.css`) Markdown oluşturucuya tanıtır. */
    private const VIEW_NAMESPACE = 'site-mail';

    /** Markdown e-posta teması: tasarım sistemi token'larının e-posta karşılığı. */
    public $theme = self::VIEW_NAMESPACE.'::theme';

    public function __construct(public readonly FormSubmission $submission)
    {
        $this->onQueue((string) config('comms.queues.messages'));
        $this->locale((string) config('locales.default'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [(string) $this->submission->email],
            subject: __('site_ops.mail.subject', [
                'brand' => app(GeneralSettings::class)->brand_name,
                'form' => $this->submission->form_key->label(),
            ]),
        );
    }

    public function content(): Content
    {
        // Tema yolu çalışma anında tanıtılır: kuyruk işçisi sınıfı yeniden kurar, kurucu çalışmaz.
        View::addNamespace(self::VIEW_NAMESPACE, resource_path('views/site/mail'));

        $identity = app(SiteIdentity::class);

        return new Content(
            markdown: 'site.mail.form-submitted',
            text: 'site.mail.form-submitted-text',
            with: [
                'brand' => $identity->name(),
                'home' => $identity->url(),
                'year' => now()->year,
                'form' => $this->submission->form_key->label(),
                'rows' => $this->rows($identity),
                'body' => (string) $this->submission->message,
                'reference' => $this->submission->public_id,
                'panelUrl' => rescue(fn (): string => FormSubmissionResource::getUrl('view', ['record' => $this->submission]), null, false),
            ],
        );
    }

    /**
     * Kaynak sayfanın sitedeki adresi: kayıtlı yol dil köküne göredir; dil öneki ve sondaki eğik çizgi `SiteUrlPolicy` ile
     * eklenir. Desteklenmeyen bir dil kaydı ana dile düşer.
     */
    private function sourcePath(string $language, string $source): string
    {
        $policy = app(SiteUrlPolicy::class);

        return $policy->path(in_array($language, $policy->locales(), true) ? $language : $policy->defaultLocale(), $source);
    }

    /**
     * Bilgi tablosunun satırları (etiket, değer); boş değerler basılmaz.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function rows(SiteIdentity $identity): array
    {
        $submission = $this->submission;
        $language = (string) $submission->locale;
        $source = (string) data_get($submission->payload, 'source_path', '');

        $values = [
            'name' => $submission->name,
            'email' => $submission->email,
            'phone' => $submission->phone,
            'company' => $submission->company,
            'subject' => $submission->subject,
            'language' => config('locales.supported.'.$language, $language),
            'source' => $source === '' ? null : $identity->url($this->sourcePath($language, $source)),
            'received' => $submission->created_at?->isoFormat('LLL'),
        ];

        $rows = [];

        foreach ($values as $key => $value) {
            if (filled($value)) {
                $rows[] = [__('site_ops.mail.fields.'.$key), (string) $value];
            }
        }

        return $rows;
    }

    /**
     * Ziyaretçi metnini Markdown'da düz metin olarak gösterilecek biçime çevirir: her noktalama işareti ters eğik çizgiyle kaçışlanır
     * (biçimlendirme, bağlantı ve HTML etkisiz kalır), satırlar kırpılır. `multiline` paragrafları ve satır sonlarını korur
     * (paragraf = boş satır, satır sonu = ters eğik çizgili sert satır sonu), aksi halde metni tek satıra indirir.
     */
    public static function escapeMarkdown(string $text, bool $multiline = false): string
    {
        $escaped = (string) preg_replace('/([!-\/:-@\[-`{-~])/', '\\\\$1', self::cleanText($text, $multiline));

        if (! $multiline) {
            return $escaped;
        }

        $paragraphs = array_map(
            static fn (string $paragraph): string => str_replace("\n", "\\\n", $paragraph),
            explode("\n\n", $escaped),
        );

        return implode("\n\n", $paragraphs);
    }

    /**
     * Düz metin e-postası ve tablo hücreleri için temizlenmiş değer: denetim karakterleri atılır, satır sonları
     * normalleşir (tek satır isteniyorsa boşluğa çevrilir), art arda boş satırlar tek boş satıra iner.
     */
    public static function cleanText(string $text, bool $multiline = false): string
    {
        $clean = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', str_replace(["\r\n", "\r"], "\n", $text)));

        if (! $multiline) {
            return (string) preg_replace('/\s+/u', ' ', $clean);
        }

        $lines = array_map('trim', explode("\n", $clean));

        return (string) preg_replace("/\n{3,}/", "\n\n", implode("\n", $lines));
    }
}
