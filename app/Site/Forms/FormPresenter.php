<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;
use App\Enums\Cms\PageKind;
use App\Models\Cms\Page;
use App\Site\Routing\SiteUrlGenerator;
use App\Support\DesignSystem\ErrorSummary;
use Illuminate\Support\MessageBag;

/**
 * Bir formun görünüm verisini kurar (`site.forms.form` şablonu): gönderim adresi, alan listesi, etiketler, rıza satırı,
 * bot koruması bileşeni ve (hatalı gönderimde) girilen değerler ile hata iletileri. Görünür metin `site_ui` / `site_forms`
 * dil dosyalarından, adresler `SiteUrlGenerator`'dan gelir; sabit adres ya da metin yoktur.
 *
 * Sayfa önbelleğine giren HTML herkes için aynıdır: belirteç alanı bu yüzden BOŞ basılır; `site-forms.js` ve sunucu tarafı
 * yeniden gönderim akışı (bkz. `FormFailureResponder`) onu doldurur.
 */
final class FormPresenter
{
    /** Rıza metni sürümü verilmediğinde kullanılan varsayılan (blok, sunucu doğrulaması ve çizim aynı değeri kullanır). */
    public const DEFAULT_CONSENT_VERSION = 'v1';

    /** Alan tanımları: tür, tarayıcı otomatik doldurma ipucu, üst sınır (`SubmitFormRequest` ile aynı) ve yerleşim (`span`: `full` = tam genişlik, `null` = yan yana). */
    private const FIELDS = [
        'name' => ['type' => 'text', 'autocomplete' => 'name', 'max' => 150, 'span' => null],
        'email' => ['type' => 'email', 'autocomplete' => 'email', 'max' => 190, 'span' => null],
        'phone' => ['type' => 'tel', 'autocomplete' => 'tel', 'max' => 40, 'span' => null],
        'company' => ['type' => 'text', 'autocomplete' => 'organization', 'max' => 190, 'span' => null],
        'subject' => ['type' => 'text', 'autocomplete' => 'off', 'max' => 190, 'span' => 'full'],
        'message' => ['type' => 'textarea', 'autocomplete' => 'off', 'max' => 5000, 'span' => 'full'],
    ];

    /** Zorunlu alanlar. */
    private const REQUIRED = ['name', 'phone', 'email', 'message'];

    /** @var array<string, string|null> Dil => gizlilik sayfası yolu (aynı istekte tek sorgu). */
    private array $privacyPaths = [];

    public function __construct(
        private readonly SiteUrlGenerator $urls,
        private readonly FormCaptcha $captcha,
        private readonly FormOutcomes $outcomes,
    ) {}

    /**
     * @param  string  $path  Formun çizildiği sayfanın dil köküne göre yolu (hatalı gönderimde aynı sayfaya dönmek için).
     * @return array<string, mixed>
     */
    public function make(FormKey $form, string $locale, string $path, bool $showPhone = true, bool $showCompany = true, string $consentVersion = self::DEFAULT_CONSENT_VERSION): array
    {
        $this->outcomes->markRendered($form);

        $outcome = $this->outcomes->for($form);
        $old = $outcome === null ? [] : $outcome->old;
        $errors = $outcome === null ? [] : $outcome->errors;
        $id = 'site-form-'.str_replace('_', '-', $form->value);

        return [
            'id' => $id,
            'form' => $form->value,
            'action' => $this->urls->route('site.forms.submit', $locale, ['form' => $form->value]).'#'.$id,
            'tokenUrl' => $this->urls->route('site.forms.token', $locale, ['form' => $form->value]),
            'returnTo' => $path,
            'consentVersion' => $consentVersion,
            'token' => $outcome === null ? '' : $outcome->token,
            'honeypot' => FormToken::HONEYPOT,
            'notice' => $outcome?->notice,
            'noticeVariant' => $this->noticeVariant($errors),
            'summary' => $this->summary($id, $errors),
            'fields' => $this->fields($form, $id, $locale, $showPhone, $showCompany, $old, $errors),
            'consent' => [
                'checked' => ($old['consent'] ?? '') !== '',
                'error' => $errors['consent'][0] ?? null,
                'policyHref' => $this->privacyPath($locale),
            ],
            'captcha' => $this->captcha->siteKey() === null ? null : ['siteKey' => $this->captcha->siteKey(), 'scriptUrl' => $this->captcha->scriptUrl()],
            'submit' => __("site_forms.forms.{$form->value}.submit", [], $locale),
        ];
    }

    /**
     * @param  array<string, string>  $old
     * @param  array<string, list<string>>  $errors
     * @return list<array<string, mixed>>
     */
    private function fields(FormKey $form, string $id, string $locale, bool $showPhone, bool $showCompany, array $old, array $errors): array
    {
        // Sıra: Ad Soyad / Şirket, Telefon / E-posta (ikili satırlar), ardından tam genişlikte Konu ve Mesaj.
        $names = ['name'];

        if ($showCompany) {
            $names[] = 'company';
        }

        if ($showPhone) {
            $names[] = 'phone';
        }

        $names[] = 'email';

        // Konu yalnız iletişim formunda sorulur; demo talebinde mesajın kendisi konudur.
        if ($form === FormKey::Contact) {
            $names[] = 'subject';
        }

        $names[] = 'message';

        $fields = array_map(fn (string $name): array => [
            'name' => $name,
            'id' => $id.'-'.$name,
            'label' => __('site_ui.forms.fields.'.$name, [], $locale),
            'help' => null,
            'required' => in_array($name, self::REQUIRED, true),
            'value' => $old[$name] ?? '',
            'error' => $errors[$name][0] ?? null,
            ...self::FIELDS[$name],
        ], $names);

        // Yan yana alanlar tek sayıdaysa son kısa alan boşta kalmasın diye tam genişliğe alınır.
        $short = array_keys(array_filter($fields, fn (array $field): bool => $field['span'] === null));

        if (count($short) % 2 === 1) {
            $fields[array_last($short)]['span'] = 'full';
        }

        return $fields;
    }

    /**
     * Hata özeti satırları: yalnız alan hataları varken; belirteç yenileme ve bot doğrulaması iletisi üstteki uyarıda kalır.
     *
     * @param  array<string, list<string>>  $errors
     * @return list<array{id: string|null, message: string}>
     */
    private function summary(string $id, array $errors): array
    {
        $errors = array_diff_key($errors, ['form_token' => true, 'captcha' => true]);
        $fields = [];

        foreach ([...array_keys(self::FIELDS), 'consent'] as $name) {
            $fields[$name] = $id.'-'.$name;
        }

        return ErrorSummary::entries(new MessageBag($errors), $fields);
    }

    /**
     * Alan hatası varsa kırmızı, yalnız "tekrar gönderin" iletisiyse uyarı tonu.
     *
     * @param  array<string, list<string>>  $errors
     */
    private function noticeVariant(array $errors): string
    {
        return array_diff(array_keys($errors), ['form_token']) === [] && ! isset($errors['captcha']) ? 'warning' : 'destructive';
    }

    /** Gizlilik sayfasının dildeki yolu; sayfa yayımda değilse null (rıza satırı bağlantısız yazılır). */
    private function privacyPath(string $locale): ?string
    {
        if (! array_key_exists($locale, $this->privacyPaths)) {
            $page = Page::query()->where('kind', PageKind::Privacy)->first();
            $this->privacyPaths[$locale] = $page === null ? null : $this->urls->path($page, $locale);
        }

        return $this->privacyPaths[$locale];
    }
}
