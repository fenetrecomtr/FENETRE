<?php

namespace App\Site\Rendering\Sections\Forms;

use App\Enums\Cms\FormKey;
use App\Site\Forms\FormAssets;
use App\Site\Forms\FormPresenter;
use App\Site\Rendering\Sections\SectionMapper;
use App\Site\Rendering\SiteContext;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

/**
 * `contact_form` bloğu -> iletişim ya da demo talebi formu. Hangi form olduğu (`form_key`), telefon/şirket alanlarının
 * görünürlüğü ve rıza metni sürümü blok verisinden gelir; başlık ve giriş metni panelde yazıldığı gibi basılır.
 * Form, JS olmadan tam çalışır (bkz. `FormPresenter`); önbellekteki HTML'de belirteç alanı boştur.
 */
final class ContactFormMapper implements SectionMapper
{
    public function __construct(
        private readonly FormPresenter $presenter,
        private readonly FormAssets $assets,
    ) {}

    public function key(): string
    {
        return 'contact_form';
    }

    public function render(array $data, SiteContext $context): Htmlable|string
    {
        $form = FormKey::tryFrom(is_string($data['form_key'] ?? null) ? $data['form_key'] : '');

        if ($form === null) {
            return '';
        }

        return new HtmlString(view('site.forms.section', [
            'assets' => $this->assets->tags($context),
            'title' => $this->text($data, 'title'),
            'intro' => $this->text($data, 'intro'),
            'form' => $this->presenter->make(
                $form,
                $context->locale,
                $context->path,
                showPhone: (bool) ($data['show_phone'] ?? true),
                showCompany: (bool) ($data['show_company'] ?? true),
                consentVersion: $this->text($data, 'consent_version') ?: 'v1',
            ),
        ])->render());
    }

    /** @param  array<string, mixed>  $data */
    private function text(array $data, string $field): string
    {
        $value = $data[$field] ?? null;

        return is_scalar($value) ? trim((string) $value) : '';
    }
}
