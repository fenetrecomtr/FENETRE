<?php

use App\Enums\Billing\InvoiceStatus;
use App\Enums\Billing\TaxIdStatus;
use App\Support\Countries;
use App\Support\Money;
use Illuminate\Support\Facades\Blade;

/* Aşama 2 görünüm düzeltmeleri: biçimleyiciler, kaçışlama ve bileşen davranışı için geri dönüş testleri. */

it('formats a tax rate in the locale of the document', function () {
    expect(Money::percent('20.0000', 'en'))->toBe('20%')
        ->and(Money::percent('0.0000', 'en'))->toBe('0%')
        ->and(Money::percent('7.5000', 'de'))->toContain('7,5')
        ->and(Money::percent('20.0000', 'fr'))->toContain('20');
});

it('names a country in the requested language and falls back to the code', function () {
    expect(Countries::name('DE', 'tr'))->toBe('Almanya')
        ->and(Countries::name('de', 'en'))->toBe('Germany')
        ->and(Countries::name('ZZ', 'en'))->toBe('ZZ');
});

it('resolves an enum label in an explicit locale', function () {
    expect(InvoiceStatus::cases()[0]->getLabel('de'))->toBe(__('billing.enums.invoice_status.'.InvoiceStatus::cases()[0]->value, [], 'de'));
});

it('gives every tax id status a design system badge variant', function () {
    expect(TaxIdStatus::Valid->badgeVariant())->toBe('success')
        ->and(TaxIdStatus::Invalid->badgeVariant())->toBe('destructive')
        ->and(TaxIdStatus::Unavailable->badgeVariant())->toBe('warning');
});

it('escapes icon attribute values', function () {
    $html = Blade::render('<x-ui.icon name="check" :label="$label" />', ['label' => '"><script>x</script>']);

    expect($html)->not->toContain('<script>')->toContain('&quot;&gt;&lt;script&gt;');
});

it('builds a bounded page list however large the current page is', function () {
    $html = Blade::render('<x-ui.pagination :current="1000000000" :last="5" href="/p/:page" />');

    expect(substr_count($html, 'href="/p/'))->toBeLessThan(10);
});

it('uppercases auth visual initials with the Turkish rule', function () {
    app()->setLocale('tr');

    expect(Blade::render('<x-ui.auth-visual name="ilk ürün" title="T" />'))->toContain('İÜ');
});

it('keeps price rows aligned when a plan without a price is dropped', function () {
    $html = Blade::render('<x-ui.section.pricing-compare title="P" :plans="$plans" :groups="$groups" />', [
        'plans' => [['name' => 'A', 'price' => '1'], ['name' => 'Bos', 'price' => ''], ['name' => 'C', 'price' => '3']],
        'groups' => [['rows' => [['label' => 'Satir', 'values' => ['ILK', 'ARA', 'SON']]]]],
    ]);

    expect($html)->toContain('ILK')->toContain('SON')->not->toContain('ARA');
});

it('renders tag list items inside a description list without an invalid chip variant', function () {
    $html = Blade::render('<x-ui.description-list variant="divided"><x-ui.description-list.item term="T"><x-ui.tag-list :items="[\'Bir\']" /></x-ui.description-list.item></x-ui.description-list>');

    expect($html)->toContain('Bir')->toContain('class="ui-chip" data-variant="soft"');
});
