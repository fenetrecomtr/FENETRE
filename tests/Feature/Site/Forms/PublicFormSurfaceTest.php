<?php

use App\Enums\Cms\PageKind;
use App\Enums\Comms\NotificationCategory;
use App\Models\Comms\ContactPreference;
use App\Services\Comms\Preferences\UnsubscribeLinkSigner;
use Symfony\Component\Finder\Finder;
use Tests\Feature\Site\SiteFixtures;
use Tests\Support\Billing\BillingFixtures;

/*
| Herkese açık form yüzeyleri: doğrulamanın tek kaynağı sunucudur (`novalidate`, nitelikler kalır), rıza cümlesi her dilde
| noktalamadan önce boşluk bırakmaz, belirteç isteği süre sınırlıdır, fatura bağlantısı ve tercih sayfası dürüst ve ortak stildedir.
*/

/**
 * @return list<string> Herkese açık POST formlarını kuran şablonlar: `x-ui.form` çağrıları (varsayılan yöntem POST) ve - olmamalı - ham `<form method="post">` etiketleri.
 */
function publicPostFormCalls(): array
{
    $calls = [];
    $directories = array_map(fn (string $directory): string => resource_path('views/'.$directory), ['site/forms', 'billing', 'support', 'status', 'comms']);

    foreach (Finder::create()->files()->in($directories)->name('*.blade.php') as $file) {
        $source = preg_replace('/\{\{--.*?--\}\}/s', '', $file->getContents());
        preg_match_all('/<(?:x-ui\.form|form)\b(?:\{\{.*?\}\}|[^<>{]|\{(?!\{))*>/s', $source, $matches);

        foreach ($matches[0] as $tag) {
            if (! preg_match('/\smethod="(?!post")/', $tag)) {
                $calls[] = $file->getRelativePathname().': '.$tag;
            }
        }
    }

    return $calls;
}

it('leaves validation of every public POST form to the server', function () {
    $calls = publicPostFormCalls();
    $raw = array_values(array_filter($calls, fn (string $call): bool => str_contains($call, ': <form')));

    // Ham <form> yoktur: her form `x-ui.form` ile kurulur ve `novalidate` o bileşenin şablonunda tek yerde basılır.
    expect(count($calls))->toBeGreaterThanOrEqual(10)
        ->and($raw)->toBe([])
        ->and((string) file_get_contents(resource_path('views/components/ui/form.blade.php')))->toMatch('/<form novalidate\s/');
});

it('keeps the field requirements on a form without browser validation', function () {
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $html = $this->get('/contact/')->assertOk()->getContent();

    expect($html)->toMatch('/<form(?=[^>]*data-site-form)(?=[^>]*\snovalidate)[^>]*>/')
        ->toMatch('/<input(?=[^>]*name="email")(?=[^>]*type="email")(?=[^>]*\srequired)[^>]*>/');
});

it('leaves no space between the privacy link and the punctuation in the consent sentence', function (string $locale) {
    SiteFixtures::everywhere(PageKind::Privacy, 'privacy');
    SiteFixtures::everywhere(PageKind::Contact, 'contact');

    $path = $locale === config('locales.default') ? '/contact/' : "/{$locale}/contact/";
    $html = $this->get($path)->assertOk()->getContent();

    expect($html)->toContain(__('site_forms.consent.policy', [], $locale))
        ->not->toMatch('#</a>\s+[.,](?=\s|<)#');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('gives up on a token request that never answers', function () {
    expect((string) file_get_contents(resource_path('js/entries/site-forms.js')))
        ->toContain('AbortSignal?.timeout?.(TOKEN_TIMEOUT)')->toContain('signal: timeoutSignal()');
});

it('names the invoice link after its visible label and does not promise a PDF', function (string $locale) {
    $visible = __('site_customer_area.invoices.download', [], $locale);

    expect(__('site_customer_area.invoices.download_for', ['number' => 'INV-1'], $locale))->toStartWith($visible)->toContain('INV-1')
        ->and(mb_strtolower($visible))->not->toContain('pdf');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('draws the contact preference page with the static token stylesheet only', function () {
    $customer = BillingFixtures::customer();
    $url = app(UnsubscribeLinkSigner::class)->pageUrl(ContactPreference::TYPE_CUSTOMER, $customer->getKey(), 'en');

    $html = $this->get($url)->assertOk()->getContent();

    expect($html)->toContain('/errors/errors.css')->toContain('class="sys-preferences"')->toContain('sys-button')
        ->toContain('name="subscribe['.NotificationCategory::Product->value.']"')
        ->not->toContain('<style')->not->toMatch('/\sstyle=/')->not->toMatch('/#[0-9a-fA-F]{6}\b/')->not->toContain('<script')
        ->and((string) file_get_contents(public_path('errors/errors.css')))->toContain('.sys-choice')->toContain('min-height: 2.75rem');
});

it('says that no script is gated by the consent notice', function (string $locale) {
    expect(__('cms_panel.site_settings.consent_hint', [], $locale))->not->toStartWith('cms_panel.')
        ->and(implode(' ', __('ops_guide.checklist.steps', [], $locale)))->toContain(['tr' => 'hiçbir betik', 'en' => 'no script', 'de' => 'kein Skript', 'fr' => 'aucun script', 'nl' => 'geen enkel script'][$locale]);
})->with(['tr', 'en', 'de', 'fr', 'nl']);
