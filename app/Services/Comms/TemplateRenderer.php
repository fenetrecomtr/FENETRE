<?php

namespace App\Services\Comms;

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Models\Comms\CommsTemplate;
use App\Services\Comms\Transport\SmsSegments;
use App\Settings\GeneralSettings;
use App\Support\DesignSystem\MailPalette;
use App\Support\DesignSystem\TokenCatalog;
use App\Support\Panel\Brand;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Spatie\LaravelSettings\Exceptions\MissingSettings;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Olay + kanal + dil için şablonu bulur ve gönderime hazır içeriğe çevirir.
 *
 * Şablon önce veritabanından (panelde düzenlenmiş), yoksa `lang/{dil}/notification_events.php` varsayılanından gelir;
 * pasif şablon `null` döner (kanal atlanır). Dil yedeği: alıcı dili -> yedek dil -> kaynak dil.
 * E-posta gövdesi Markdown'dır: satır içi HTML kapalıdır, çıktı ayrıca HTML temizleyiciden geçer ve değişken
 * değerleri Markdown çözümlemesinden SONRA yerleştirilir (değer Markdown/HTML olarak yorumlanamaz).
 */
class TemplateRenderer
{
    public function __construct(private readonly PlaceholderEngine $placeholders) {}

    /**
     * @param  array<string, mixed>  $data  Şablon değişkenleri (`recipient.name`, `action_url` ... dahil)
     * @param  bool  $redactLink  Tek kullanımlık bağlantıyı içerikten çıkarır (gönderim günlüğüne yazılacak sürüm için)
     */
    public function render(NotificationEvent $event, MessageChannel $channel, string $locale, array $data = [], bool $redactLink = false): ?RenderedMessage
    {
        $channel = $channel->templateChannel();
        $content = $this->content($event, $channel, $locale);

        if ($content === null) {
            return null;
        }

        $spec = $event->spec();
        $allowed = $spec->allowedVariables();
        $data = $this->withBase($data);

        if ($redactLink) {
            $data['action_url'] = '';
        }

        $subject = $content['subject'] !== null
            ? $this->singleLine($this->placeholders->render($content['subject'], $data, $locale, RenderMode::Plain, $allowed))
            : null;

        $action = $this->action($content, $spec->action, $data, $locale, $allowed, $redactLink);
        $text = $this->placeholders->render($content['body'], $data, $locale, RenderMode::Plain, $allowed);

        return match ($channel) {
            MessageChannel::Mail => $this->mail($content, $subject, $action, $data, $locale, $allowed, $text, $redactLink),
            MessageChannel::Sms => $this->sms($content, trim($text), $locale),
            default => new RenderedMessage($locale, $subject, trim($text), trim($text), null, $action['label'], $action['url'], $content['template_id'], $content['version']),
        };
    }

    /**
     * Şablon metnindeki beyaz liste dışı değişkenler (kaydetme doğrulaması).
     *
     * @return list<string>
     */
    public function unknownVariables(NotificationEvent $event, string $text): array
    {
        return $this->placeholders->unknownPaths($text, $event->spec()->allowedVariables());
    }

    /**
     * @param  array{label: ?string, url: ?string}  $action
     * @param  array<string, mixed>  $data
     * @param  array{subject: ?string, body: string, preheader: ?string, template_id: ?int, version: ?int}  $content
     * @param  list<string>  $allowed
     */
    private function mail(array $content, ?string $subject, array $action, array $data, string $locale, array $allowed, string $text, bool $redactLink): RenderedMessage
    {
        $subject ??= Brand::name();
        $body = $this->placeholders->render($this->sanitize($this->markdown($content['body'])), $data, $locale, RenderMode::Html, $allowed);
        $name = $this->singleLine((string) $data['recipient.name']);
        $greeting = $name !== ''
            ? __('comms.mail.greeting', ['name' => $name], $locale)
            : __('comms.mail.greeting_anonymous', [], $locale);
        $footer = __('comms.mail.footer', ['brand' => Brand::name()], $locale);
        $unsubscribeUrl = $this->safeUrl($data['unsubscribe_url'] ?? null);
        $preheader = $content['preheader'] !== null
            ? $this->singleLine($this->placeholders->render($content['preheader'], $data, $locale, RenderMode::Plain, $allowed))
            : null;

        $html = view('comms.mail.layout', [
            'locale' => $locale,
            'subject' => $subject,
            'preheader' => $preheader,
            'brand' => Brand::name(),
            'palette' => MailPalette::fromTokens(app(TokenCatalog::class)),
            'greeting' => $greeting,
            'body' => $body,
            'actionLabel' => $action['label'],
            'actionUrl' => $action['url'],
            'linkRedacted' => $redactLink && $action['label'] !== null,
            'linkRedactedNote' => __('comms.mail.link_redacted', [], $locale),
            'footer' => $footer,
            'unsubscribeUrl' => $unsubscribeUrl,
            'unsubscribeLabel' => __('comms.mail.unsubscribe', [], $locale),
        ])->render();

        $plain = $greeting."\n\n".$this->stripMarkdown($text);

        if ($action['url'] !== null) {
            $plain .= "\n\n".$action['label'].': '.$action['url'];
        } elseif ($redactLink && $action['label'] !== null) {
            $plain .= "\n\n".__('comms.mail.link_redacted', [], $locale);
        }

        $plain .= "\n\n-- \n".$footer;

        if ($unsubscribeUrl !== null) {
            $plain .= "\n".__('comms.mail.unsubscribe', [], $locale).': '.$unsubscribeUrl;
        }

        return new RenderedMessage($locale, $subject, $plain, $this->stripMarkdown($text), $html, $action['label'], $action['url'], $content['template_id'], $content['version']);
    }

    /** @param  array{subject: ?string, body: string, preheader: ?string, template_id: ?int, version: ?int}  $content */
    private function sms(array $content, string $text, string $locale): RenderedMessage
    {
        $analysis = SmsSegments::analyze($text);

        return new RenderedMessage($locale, null, $text, $text, null, null, null, $content['template_id'], $content['version'], $analysis['segments'], $analysis['encoding']);
    }

    /**
     * Düğme etiketi ve adresi. Adres yalnız http/https olabilir (`javascript:` vb. reddedilir).
     *
     * @param  array{action_label: ?string, action_url_template: ?string}|array<string, mixed>  $content
     * @param  array<string, mixed>  $data
     * @param  list<string>  $allowed
     * @return array{label: ?string, url: ?string}
     */
    private function action(array $content, ?string $actionKey, array $data, string $locale, array $allowed, bool $redactLink): array
    {
        $label = $content['action_label'] ?? ($actionKey !== null ? $this->langValue('notification_events.actions.'.$actionKey, $locale) : null);

        if ($label === null) {
            return ['label' => null, 'url' => null];
        }

        $url = $redactLink ? '' : $this->singleLine($this->placeholders->render($content['action_url_template'] ?? '{{ action_url }}', $data, $locale, RenderMode::Plain, $allowed));
        $valid = filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);

        return ['label' => $label, 'url' => $valid ? $url : null];
    }

    /**
     * Şablon içeriği: veritabanı satırı (varsa) yoksa dil dosyası varsayılanı; pasifse veya hiç yoksa null.
     *
     * @return array{subject: ?string, body: string, preheader: ?string, action_label: ?string, action_url_template: ?string, template_id: ?int, version: ?int}|null
     */
    private function content(NotificationEvent $event, MessageChannel $channel, string $locale): ?array
    {
        $row = $this->row($event, $channel);

        if ($row !== null) {
            if (! $row->is_active) {
                return null;
            }

            $body = $this->translation($row, 'body', $locale);

            if ($body !== null) {
                return [
                    'subject' => $this->translation($row, 'subject', $locale),
                    'body' => $body,
                    'preheader' => $this->translation($row, 'preheader', $locale),
                    'action_label' => $this->translation($row, 'action_label', $locale),
                    'action_url_template' => $row->action_url_template,
                    'template_id' => $row->getKey(),
                    'version' => $row->version,
                ];
            }
        }

        $base = 'notification_events.'.$event->value.'.';
        $body = $this->langValue($base.($channel === MessageChannel::Mail ? 'body' : 'short'), $locale);

        if ($body === null) {
            Log::warning('comms.template_missing', ['event' => $event->value, 'channel' => $channel->value]);

            return null;
        }

        return [
            'subject' => $channel === MessageChannel::Sms ? null : $this->langValue($base.'subject', $locale),
            'body' => $body,
            'preheader' => null,
            'action_label' => null,
            'action_url_template' => null,
            'template_id' => null,
            'version' => null,
        ];
    }

    /** Veritabanı hazır değilse (kurulum öncesi) varsayılan metne düşülür. */
    private function row(NotificationEvent $event, MessageChannel $channel): ?CommsTemplate
    {
        try {
            return CommsTemplate::query()->forEvent($event, $channel)->first();
        } catch (QueryException) {
            return null;
        }
    }

    private function translation(CommsTemplate $row, string $attribute, string $locale): ?string
    {
        $translations = $row->getTranslations($attribute);

        foreach ($this->localeChain($locale) as $candidate) {
            if (filled($translations[$candidate] ?? null)) {
                return (string) $translations[$candidate];
            }
        }

        return null;
    }

    private function langValue(string $key, string $locale): ?string
    {
        foreach ($this->localeChain($locale) as $candidate) {
            if (Lang::has($key, $candidate, false)) {
                $value = Lang::get($key, [], $candidate, false);

                if (is_string($value) && $value !== '') {
                    return $value;
                }
            }
        }

        return null;
    }

    /** @return list<string> */
    private function localeChain(string $locale): array
    {
        return array_values(array_unique([$locale, (string) config('locales.fallback'), (string) config('locales.source')]));
    }

    /**
     * Markdown'ı HTML'e çevirir; satır içi HTML ve güvensiz bağlantılar kapalıdır.
     * Yer tutucu değerleri bu aşamada yoktur, bu yüzden değerler Markdown olarak yorumlanamaz.
     */
    private function markdown(string $text): string
    {
        return (string) Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** Markdown çıktısını yalnız güvenli e-posta etiketlerine ve https/mailto bağlantılarına indirger. */
    private function sanitize(string $html): string
    {
        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('strong')
            ->allowElement('em')
            ->allowElement('code')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('a', ['href'])
            ->allowLinkSchemes(['https', 'mailto'])
            ->allowRelativeLinks(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    /** E-postanın düz metin sürümü için Markdown işaretlerini sadeleştirir. */
    private function stripMarkdown(string $text): string
    {
        $text = (string) preg_replace('/^#{1,6}\s*/m', '', $text);

        return trim((string) preg_replace('/(\*\*|__|`)/', '', $text));
    }

    private function singleLine(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }

    /**
     * Dağıtıcının vermediği ortak değişkenleri (marka adı/adresi) tamamlar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withBase(array $data): array
    {
        $data['brand.name'] ??= Brand::name();
        $data['brand.url'] ??= $this->siteUrl();
        $data['repeat_count'] ??= '';
        $data['action_url'] ??= '';

        if (isset($data['recipient']['name'])) {
            $data['recipient.name'] ??= $data['recipient']['name'];
        }

        $data['recipient.name'] ??= '';

        return $data;
    }

    /** Yalnız http/https adresleri geçer (imzalı tercih bağlantısı dışında bir değer gelirse yok sayılır). */
    private function safeUrl(mixed $url): ?string
    {
        return is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true) ? $url : null;
    }

    private function siteUrl(): string
    {
        try {
            return app(GeneralSettings::class)->site_url ?: (string) config('app.url');
        } catch (QueryException|MissingSettings) {
            return (string) config('app.url');
        }
    }
}
