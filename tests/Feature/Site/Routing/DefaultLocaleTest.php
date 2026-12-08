<?php

use App\Enums\Cms\PageKind;
use App\Filament\Pages\ManageGeneralSettings;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\Site\SiteFixtures;

/*
| Ana dil tek kaynaktan (kurulum yapılandırması) gelir: panel onu değiştiremez, veritabanında kalmış eski bir kayıt hiçbir
| çıktıyı etkilemez ve adres şeması, canonical, hreflang, site haritası, `.md` ikizi, dil değiştirici ile manifest uyuşur.
*/

/** Ana dil ayarının eskiden tutulduğu satıra, adres şemasıyla çelişen bir değer yazar. */
function storeStaleDefaultLocale(string $locale): void
{
    DB::table('settings')->updateOrInsert(
        ['group' => 'general', 'name' => 'default_locale'],
        ['payload' => json_encode($locale), 'locked' => false],
    );
    app()->forgetInstance(GeneralSettings::class);
}

it('keeps no editable default locale in the settings', function () {
    expect(property_exists(GeneralSettings::class, 'default_locale'))->toBeFalse()
        ->and(DB::table('settings')->where('group', 'general')->where('name', 'default_locale')->exists())->toBeFalse();
});

it('shows the primary site language in the panel and offers no other one', function () {
    $this->actingAs(User::factory()->owner()->create());
    $primary = app(SiteUrlPolicy::class)->defaultLocale();

    $component = Livewire::test(ManageGeneralSettings::class)->assertFormSet(['default_locale' => $primary]);

    $component->assertFormFieldExists('default_locale', checkFieldUsing: fn ($field): bool => array_keys($field->getOptions()) === [$primary]);
    $component->call('save')->assertHasNoFormErrors();

    expect(DB::table('settings')->where('group', 'general')->where('name', 'default_locale')->exists())->toBeFalse();
});

it('rejects a tampered default locale', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageGeneralSettings::class)
        ->set('data.default_locale', 'de')
        ->call('save')
        ->assertHasFormErrors(['default_locale']);
});

it('keeps every public output on the unprefixed primary language even with a stale stored value', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    SiteFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about', 'de' => 'ueber-uns']);
    storeStaleDefaultLocale('de');

    $html = $this->get('/hakkimizda/')->assertOk()->getContent();

    expect($html)->toContain('<html lang="tr"')
        ->toMatch('#<link rel="canonical" href="[^"]+(?<!/tr)/hakkimizda/"#')
        ->toMatch('#hreflang="x-default" href="[^"]+(?<!/tr)(?<!/de)/hakkimizda/"#')
        ->toMatch('#<a href="/hakkimizda/"(?=[^>]*\sdata-current="true")#')
        ->not->toContain('/tr/');

    $sitemap = $this->get('/sitemap.xml')->assertOk()->getContent();
    preg_match_all('#<loc>([^<]+)</loc>#', $sitemap, $children);

    foreach ($children[1] as $child) {
        $xml = $this->get((string) parse_url($child, PHP_URL_PATH))->assertOk()->getContent();

        expect($xml)->not->toContain('/tr/');
    }

    $this->get('/hakkimizda.md')->assertOk();
    $this->get('/en/about.md')->assertOk();
    $this->get('/tr/hakkimizda/')->assertNotFound();
    $this->get('/tr/hakkimizda.md')->assertNotFound();

    expect($this->get('/manifest.webmanifest')->assertOk()->json('lang'))->toBe('tr')
        ->and($this->get(route('pwa.admin.manifest'))->assertOk()->json('lang'))->toBe('tr');
});
