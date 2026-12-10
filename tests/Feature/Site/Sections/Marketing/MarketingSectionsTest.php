<?php

use App\Enums\Cms\PageKind;
use App\Filament\Forms\Cms\BlockFieldComponents;
use App\Filament\Pages\Cms\ManageSiteSettings;
use App\Models\Cms\Screenshot;
use App\Models\User;
use App\Site\Blocks\BlockField;
use App\Site\Blocks\BlockRegistry;
use App\Site\Rendering\Sections\SectionMapperRegistry;
use App\Site\Rendering\SiteContext;
use App\Site\Settings\SiteSettings;
use App\Support\Media\MediaUploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Site\SiteFixtures;

/*
| Pazarlama blokları (hero ... callout) -> tasarım sistemi section eşleyicileri: HTML iskeleti, başlık hiyerarşisi,
| erişilebilir ad bağları, eksik alan dayanıklılığı, kaçışlama, yerleşim değişimi ve medya çözümü.
*/

/** Blok anahtarı => her alanı dolu örnek veri. */
function marketingFullData(): array
{
    $buttons = [['label' => 'Birinci', 'url' => '/iletisim/', 'style' => 'primary'], ['label' => 'Ikinci', 'url' => 'https://example.org/x', 'style' => 'secondary']];

    return [
        'hero' => ['badge' => 'Yeni', 'eyebrow' => 'Ust etiket', 'title' => 'Hero baslik', 'subtitle' => 'Alt baslik metni', 'buttons' => $buttons],
        'section_intro' => ['eyebrow' => 'Etiket', 'title' => 'Giris baslik', 'text' => 'Giris metni'],
        'feature_grid' => ['title' => 'Ozellik baslik', 'intro' => 'Giris', 'columns' => '3', 'items' => [
            ['icon' => 'heroicon-o-bolt', 'title' => 'Bir', 'text' => 'Metin bir', 'url' => '/iletisim/'],
            ['icon' => 'heroicon-o-yok-boyle-bir-ikon', 'title' => 'Iki', 'text' => 'Metin iki'],
            ['title' => 'Uc', 'text' => 'Metin uc'],
        ]],
        'feature_split' => ['title' => 'Bolunmus baslik', 'text' => 'Metin', 'bullets' => ['Madde bir', 'Madde iki'], 'image_position' => 'left', 'cta_label' => 'Git', 'cta_url' => '/iletisim/'],
        'steps' => ['title' => 'Adim baslik', 'items' => [['title' => 'Bir', 'text' => 'Metin'], ['title' => 'Iki', 'text' => 'Metin']]],
        'stats' => ['title' => 'Rakam baslik', 'items' => [['value' => '99', 'label' => 'Birinci'], ['value' => '%12', 'label' => 'Ikinci']]],
        'logo_cloud' => ['title' => 'Logo baslik', 'logos' => [['name' => 'Bir', 'url' => 'https://example.org'], ['name' => 'Iki'], ['name' => 'Uc']]],
        'cta_banner' => ['title' => 'Cagri baslik', 'text' => 'Cagri metni', 'buttons' => $buttons],
        'testimonial' => ['quote' => 'Harika is', 'author_name' => 'Ayse Yilmaz', 'author_title' => 'Mudur'],
        'quote' => ['text' => 'Alinti metni', 'source' => 'Kaynak'],
        'callout' => ['variant' => 'tip', 'title' => 'Not baslik', 'body' => 'Not govdesi'],
    ];
}

/** Bir bloğu verilen dilde çizer (uygulama dili de aynı dile alınır; tasarım sistemi bileşen metinleri onu kullanır). */
function renderMarketing(string $key, array $data, string $locale = 'tr', ?SiteContext $context = null): string
{
    app()->setLocale($locale);

    $mapper = app(SectionMapperRegistry::class)->get($key);

    expect($mapper)->not->toBeNull("Eşleyici yok: {$key}");

    return (string) $mapper->render($data, $context ?? new SiteContext($locale, 'x'));
}

/** Tek yüklenen PNG'yi medya kütüphanesine koyar (boyut özelliği yükleyiciden gelir). */
function marketingMedia(string $name = 'ornek.png', int $width = 48, int $height = 24): Media
{
    $image = imagecreatetruecolor($width, $height);
    ob_start();
    imagepng($image);
    $bytes = (string) ob_get_clean();
    $alt = collect(array_keys(config('locales.supported')))->mapWithKeys(fn (string $locale): array => [$locale => 'Alt '.$locale])->all();

    return app(MediaUploader::class)->store(UploadedFile::fake()->createWithContent($name, $bytes), $alt);
}

it('registers a mapper for each of the twelve marketing blocks', function () {
    $keys = array_keys(app(SectionMapperRegistry::class)->all());
    $expected = [...array_keys(marketingFullData()), 'screenshot_gallery'];

    expect($expected)->toHaveCount(12)
        ->and(array_diff($expected, $keys))->toBe([]);
});

it('renders a well-formed section skeleton in every locale', function (string $locale, string $key) {
    $html = renderMarketing($key, marketingFullData()[$key], $locale);

    expect(trim($html))->not->toBe('');

    // Her aria-labelledby, sayfada var olan bir kimliğe bağlanır.
    preg_match_all('/aria-labelledby="([^"]+)"/', $html, $labelled);

    foreach ($labelled[1] as $id) {
        expect($html)->toContain('id="'.$id.'"');
    }

    // Tek H1 yalnız hero'dadır; diğer bloklar sayfa başlığı basmaz.
    expect(substr_count($html, '<h1'))->toBe($key === 'hero' ? 1 : 0);
})->with(['tr', 'en', 'fr', 'de', 'nl'])->with(array_keys(marketingFullData()));

it('does not crash on empty data and prints nothing for required-field blocks', function (string $key) {
    expect(trim(renderMarketing($key, [])))->toBe('');
})->with(array_keys(marketingFullData()));

it('survives malformed values without crashing', function (string $key) {
    $data = ['title' => ['x'], 'text' => ['x'], 'items' => 'x', 'logos' => 5, 'buttons' => 'x', 'bullets' => 'x', 'screenshot_ids' => 'x', 'image' => 'x', 'icon' => 5];

    expect(fn () => renderMarketing($key, $data))->not->toThrow(Throwable::class);
})->with(array_keys(marketingFullData()));

it('escapes script payloads in every text field', function (string $key) {
    $payload = '<script>alert(1)</script>';
    $data = array_map(function ($value) use ($payload) {
        return match (true) {
            is_string($value) && ! str_starts_with($value, '/') && ! str_starts_with($value, 'https:') && ! in_array($value, ['tip', 'primary', 'secondary', '3', 'left'], true) => $payload,
            is_array($value) => array_map(fn ($inner) => is_array($inner) ? array_map(fn ($leaf) => is_string($leaf) && ! str_starts_with($leaf, '/') && ! str_starts_with($leaf, 'https:') && ! in_array($leaf, ['primary', 'secondary', 'heroicon-o-bolt'], true) ? $payload : $leaf, $inner) : (is_string($inner) ? $payload : $inner), $value),
            default => $value,
        };
    }, marketingFullData()[$key]);

    $html = renderMarketing($key, $data);

    expect($html)->not->toContain('<script>')->toContain('&lt;script&gt;');
})->with(array_keys(marketingFullData()));

it('uses the product hero with an image and the manifesto hero without one', function () {
    $media = marketingMedia('hero-gorsel.png', 64, 48);
    $data = marketingFullData()['hero'];

    $with = renderMarketing('hero', [...$data, 'image' => $media->getKey(), 'image_alt' => 'Elle yazilan alt']);
    $without = renderMarketing('hero', $data);

    expect($with)->toContain('data-section="hero-product"')
        ->toContain('alt="Elle yazilan alt"')->toContain('width="64"')->toContain('height="48"')->toContain('fetchpriority="high"')
        ->and($without)->toContain('ui-section-hero-manifesto')->not->toContain('<img')
        ->and($without)->toContain('Yeni · Ust etiket');
});

it('uses the system hero when the hero block carries map nodes', function () {
    $data = [...marketingFullData()['hero'], 'map_core' => 'Tek Platform', 'map_label_top' => 'Alanlar', 'caption' => 'Harita alt yazisi', 'map_nodes' => [
        ['map_side' => 'top', 'label' => 'Satis', 'caption' => 'Siparisler', 'map_icon' => 'cart'],
        ['map_side' => 'end', 'label' => 'Web Sitesi', 'map_icon' => 'no-such-icon'],
        ['map_side' => 'sideways', 'label' => 'Atilan', 'map_icon' => 'box'],
        ['map_side' => 'top', 'label' => '', 'map_icon' => 'box'],
    ]];

    $html = renderMarketing('hero', $data);

    expect($html)->toContain('data-section="hero-system"')->toContain('ui-system-map')
        ->toContain('Tek')->toContain('Alanlar')->toContain('Satis')->toContain('Siparisler')->toContain('Web Sitesi')
        ->toContain('Harita alt yazisi')->toContain('ui-sm-groups')
        ->not->toContain('Atilan')->not->toContain('data-section="hero-product"');
});

it('keeps the map decorative and lists every node in the text twin', function () {
    $html = renderMarketing('hero', [...marketingFullData()['hero'], 'map_nodes' => [['map_side' => 'start', 'label' => 'Excel', 'map_icon' => 'document']]]);

    expect($html)->toContain('<svg class="ui-sm-svg"')->toContain('aria-hidden="true"')->toContain('ui-sm-groups-name">Excel');
});

it('falls back to the plain hero when the map has no named node', function () {
    $html = renderMarketing('hero', [...marketingFullData()['hero'], 'map_core' => 'Bos', 'map_nodes' => [['map_side' => 'top', 'label' => '']]]);

    expect($html)->not->toContain('hero-system')->toContain('ui-section-hero-manifesto');
});

it('falls back to the library alt text and drops unsafe or incomplete buttons', function () {
    $media = marketingMedia();
    $data = ['title' => 'Hero', 'image' => $media->getKey(), 'buttons' => [
        ['label' => 'Kotu', 'url' => 'javascript:alert(1)'],
        ['label' => '', 'url' => '/iletisim/'],
        ['label' => 'Iyi', 'url' => '/iletisim/', 'style' => 'primary'],
    ]];

    $html = renderMarketing('hero', $data, 'en');

    expect($html)->toContain('alt="Alt en"')->toContain('Iyi')->not->toContain('Kotu')->not->toContain('javascript:');
});

it('makes the hero an h1 only when it is the first block of the page', function () {
    $first = SiteFixtures::everywhere(PageKind::About, 'about', [['type' => 'hero', 'data' => ['title' => 'Hero']]]);
    $later = SiteFixtures::everywhere(PageKind::Contact, 'contact', [['type' => 'rich_text', 'data' => ['text' => 'x']], ['type' => 'hero', 'data' => ['title' => 'Hero']]]);

    $asFirst = renderMarketing('hero', ['title' => 'Hero'], 'tr', new SiteContext('tr', 'about', $first));
    $asLater = renderMarketing('hero', ['title' => 'Hero'], 'tr', new SiteContext('tr', 'contact', $later));

    expect($asFirst)->toContain('<h1')->and($asLater)->not->toContain('<h1')->toContain('<h2');
});

it('varies the feature grid layout between consecutive blocks on the same page', function () {
    $context = new SiteContext('tr', 'x');
    $data = marketingFullData()['feature_grid'];

    $first = renderMarketing('feature_grid', $data, 'tr', $context);
    $second = renderMarketing('feature_grid', $data, 'tr', $context);

    // Öncü (vurgu tonlu) hücre: ilk blokta ilk hücre, ikinci blokta son hücre. Panel öğesinde madde ya da öne çıkan değer
    // olmadığından öncü hücre 2x2 değil geniştir (boş vurgu bloğu çizilmez).
    preg_match_all('/data-span="([a-z]+)" data-tone="([a-z]+)"/', $first, $leading);
    preg_match_all('/data-span="([a-z]+)" data-tone="([a-z]+)"/', $second, $trailing);

    expect($leading[2][0])->toBe('brand')
        ->and($leading[1][0])->toBe('wide')
        ->and(array_count_values($leading[2])['brand'])->toBe(1)
        ->and($trailing[2][count($trailing[2]) - 1])->toBe('brand')
        ->and($trailing[2][0])->toBe('default')
        ->and($first.$second)->not->toContain('data-span="hero"')
        ->and($first)->not->toBe($second);
});

it('turns the columns option of the feature grid into a layout and ignores unknown icons', function () {
    $two = renderMarketing('feature_grid', [...marketingFullData()['feature_grid'], 'columns' => '2']);
    $four = renderMarketing('feature_grid', [...marketingFullData()['feature_grid'], 'columns' => '4']);

    expect($two)->toContain('data-span="wide"')->not->toContain('data-span="hero"')
        ->and($four)->not->toContain('data-span="wide"')->not->toContain('data-span="hero"')
        // Geçerli simge ile bağlantı oku: iki çizim; bilinmeyen simge üçüncüyü eklemez.
        ->and(substr_count($four, '<svg'))->toBe(2)
        ->and($four)->not->toContain('heroicon-o-yok-boyle-bir-ikon')->not->toContain('yok-boyle-bir-ikon');
});

it('gives each block of the same type a unique id and alternates cta tone and quote variant', function () {
    $context = new SiteContext('tr', 'x');

    $firstCta = renderMarketing('cta_banner', marketingFullData()['cta_banner'], 'tr', $context);
    $secondCta = renderMarketing('cta_banner', marketingFullData()['cta_banner'], 'tr', $context);
    $firstQuote = renderMarketing('quote', marketingFullData()['quote'], 'tr', $context);
    $secondQuote = renderMarketing('quote', marketingFullData()['quote'], 'tr', $context);

    expect($firstCta)->toContain('data-tone="brand"')->toContain('ms-cta-banner-0-title')
        ->and($secondCta)->toContain('data-tone="muted"')->toContain('ms-cta-banner-1-title')
        ->and($firstQuote)->toContain('data-variant="default"')
        ->and($secondQuote)->toContain('data-variant="card"');
});

it('renders the split section on the chosen side and without an image panel when no image exists', function () {
    $media = marketingMedia('bolum.png', 40, 30);
    $data = marketingFullData()['feature_split'];

    $withImage = renderMarketing('feature_split', [...$data, 'image' => $media->getKey()]);
    $noImage = renderMarketing('feature_split', $data);
    $textOnly = renderMarketing('feature_split', ['title' => 'Yalniz baslik']);

    expect($withImage)->toContain('data-media="image"')->toContain('data-image-position="left"')->toContain('width="40"')->toContain('loading="lazy"')
        ->and($withImage)->not->toContain('feature-split-panel')
        ->and($noImage)->toContain('data-media="none"')->toContain('feature-split-panel')->not->toContain('<img')
        ->and($textOnly)->toContain('data-layout="single"');
});

it('maps callout variants to design system variants', function (string $variant, string $expected) {
    expect(renderMarketing('callout', ['variant' => $variant, 'body' => 'Govde']))->toContain('data-variant="'.$expected.'"');
})->with([['info', 'info'], ['warning', 'warning'], ['tip', 'success'], ['bogus', 'default']]);

it('sizes logos from the library dimensions and falls back to the name as a text mark', function () {
    $media = marketingMedia('logo.png', 96, 48);
    $data = ['logos' => [
        ['media' => $media->getKey(), 'name' => 'Marka Bir', 'url' => 'https://example.org'],
        ['media' => 999999, 'name' => 'Marka Iki'],
        ['name' => 'Marka Uc'],
    ]];

    $html = renderMarketing('logo_cloud', $data);

    expect($html)->toContain('width="48"')->not->toContain('height="24"')->toContain('alt="Marka Bir"')
        ->toContain('Marka Iki')->toContain('Marka Uc')->toContain('href="https://example.org"');
});

it('uses a localized fallback heading when the editor leaves the title empty', function (string $locale, string $expected) {
    $data = ['items' => marketingFullData()['steps']['items']];

    expect(renderMarketing('steps', $data, $locale))->toContain($expected);
})->with([['tr', 'Nasıl Çalışır'], ['en', 'How It Works'], ['fr', 'Comment ça marche']]);

it('renders the testimonial with initials when there is no avatar and with the image when there is one', function () {
    $media = marketingMedia('avatar.png', 32, 32);

    $plain = renderMarketing('testimonial', marketingFullData()['testimonial']);
    $withAvatar = renderMarketing('testimonial', [...marketingFullData()['testimonial'], 'avatar' => $media->getKey()]);

    expect($plain)->toContain('AY')->not->toContain('<img')
        ->and($withAvatar)->toContain('<img');
});

it('renders the screenshot gallery from explicit ids in the editor order, with captions and a focusable scroll region', function () {
    $first = Screenshot::factory()->create(['key' => 'ilk', 'caption' => ['tr' => 'Ilk yazi', 'en' => 'First caption'], 'alt' => ['tr' => 'Ilk alt', 'en' => 'First alt']]);
    $second = Screenshot::factory()->create(['key' => 'ikinci', 'caption' => ['tr' => 'Ikinci yazi'], 'alt' => ['tr' => 'Ikinci alt']]);

    foreach ([$first, $second] as $screenshot) {
        $screenshot->addMedia(UploadedFile::fake()->createWithContent($screenshot->key.'.png', (function () {
            ob_start();
            imagepng(imagecreatetruecolor(16, 10));

            return (string) ob_get_clean();
        })()))->toMediaCollection(Screenshot::MEDIA_COLLECTION);
    }

    $html = renderMarketing('screenshot_gallery', ['screenshot_ids' => [$second->getKey(), $first->getKey()]]);

    expect($html)->toContain('role="region"')->toContain('tabindex="0"')->toContain('loading="lazy"')
        ->and(strpos($html, 'Ikinci yazi'))->toBeLessThan(strpos($html, 'Ilk yazi'))
        ->and(renderMarketing('screenshot_gallery', ['screenshot_ids' => [$first->getKey()]], 'en'))->toContain('First caption')->toContain('alt="First alt"');
});

it('escapes script payloads in screenshot captions and alt texts', function () {
    $payload = '<script>alert(1)</script>';
    $screenshot = Screenshot::factory()->create(['key' => 'kacis', 'caption' => ['tr' => $payload], 'alt' => ['tr' => $payload]]);
    ob_start();
    imagepng(imagecreatetruecolor(16, 10));
    $screenshot->addMedia(UploadedFile::fake()->createWithContent('kacis.png', (string) ob_get_clean()))->toMediaCollection(Screenshot::MEDIA_COLLECTION);

    $html = renderMarketing('screenshot_gallery', ['screenshot_ids' => [$screenshot->getKey()]]);

    expect($html)->not->toContain('<script>')->toContain('&lt;script&gt;');
});

it('picks screenshots by area when no ids are given and skips inactive or imageless ones', function () {
    $shown = Screenshot::factory()->create(['key' => 'gorunen', 'area' => 'crm', 'caption' => ['tr' => 'Gorunen']]);
    Screenshot::factory()->create(['key' => 'gizli', 'area' => 'crm', 'is_active' => false, 'caption' => ['tr' => 'Gizli']]);
    Screenshot::factory()->create(['key' => 'gorselsiz', 'area' => 'crm', 'caption' => ['tr' => 'Gorselsiz']]);
    Screenshot::factory()->create(['key' => 'baska', 'area' => 'erp', 'caption' => ['tr' => 'Baska alan']]);

    ob_start();
    imagepng(imagecreatetruecolor(16, 10));
    $shown->addMedia(UploadedFile::fake()->createWithContent('gorunen.png', (string) ob_get_clean()))->toMediaCollection(Screenshot::MEDIA_COLLECTION);

    $html = renderMarketing('screenshot_gallery', ['area' => 'crm']);

    expect($html)->toContain('Gorunen')->not->toContain('Gizli')->not->toContain('Gorselsiz')->not->toContain('Baska alan');
});

/*
| Panelden beslenen isteğe bağlı section alanları: giriş (akış cümleleri, künye, kenar notları), özellik ızgarası (maddeler,
| öne çıkan değer), rakamlar (birim, not, toplam), vaka çalışmaları, ekip ve sosyal ağ ikonları. Alan boşsa çıktı değişmez.
*/

function panelSection(string $key, array $data, string $locale = 'tr'): string
{
    app()->setLocale($locale);

    return (string) app(SectionMapperRegistry::class)->get($key)->render($data, new SiteContext($locale, 'x'));
}

/** Yayın kapısındaki doğrulamadan geçmiş blok verisi. */
function panelValid(string $key, array $data): array
{
    return app(BlockRegistry::class)->get($key)->validate($data);
}

it('keeps the output unchanged when the new fields are left empty', function (string $key, array $data, array $empty) {
    // Aynı istekteki ikinci çizim kimliğe sıra eki alır; karşılaştırma ekten bağımsızdır.
    $draw = fn (array $state): string => (string) preg_replace('/(ms-[a-z-]+-0)-\d+/', '$1', panelSection($key, $state));

    expect($draw([...$data, ...$empty]))->toBe($draw($data));

    $block = app(BlockRegistry::class)->get($key);

    expect($block->searchText([...$data, ...$empty]))->toBe($block->searchText($data))
        ->and($block->markdown([...$data, ...$empty], new SiteContext('tr', 'x')))->toBe($block->markdown($data, new SiteContext('tr', 'x')));
})->with([
    'hero' => ['hero', ['title' => 'Baslik'], ['clauses' => [], 'meta' => [], 'notes' => [], 'caption' => null]],
    'feature_grid' => ['feature_grid', ['items' => [['title' => 'Bir'], ['title' => 'Iki'], ['title' => 'Uc']]], ['items' => [['title' => 'Bir', 'points' => [], 'stat' => null, 'stat_label' => null], ['title' => 'Iki', 'points' => []], ['title' => 'Uc']]]],
    'stats' => ['stats', ['items' => [['value' => '1', 'label' => 'Bir'], ['value' => '2', 'label' => 'Iki']]], ['total_label' => null, 'total_value' => null, 'total_unit' => '', 'total_note' => null]],
]);

it('prints the manifesto clauses and key facts, and leaves them out of the product hero', function () {
    $data = panelValid('hero', ['title' => 'Baslik', 'clauses' => ['Akis cumlesi'], 'meta' => [['label' => 'Kunye', 'value' => 'Deger']], 'notes' => [['title' => 'Kenar notu', 'text' => 'Not metni']], 'caption' => 'Gorsel yazisi']);
    $block = app(BlockRegistry::class)->get('hero');

    expect(panelSection('hero', $data))->toContain('Akis cumlesi')->toContain('Kunye')->toContain('Deger')->not->toContain('Kenar notu')
        ->and($block->searchText($data))->toContain('Akis cumlesi')->toContain('Kunye')->not->toContain('Kenar notu')->not->toContain('Gorsel yazisi')
        ->and($block->searchText([...$data, 'image' => 1]))->toContain('Kenar notu')->toContain('Gorsel yazisi')->not->toContain('Akis cumlesi')
        ->and($block->markdown($data, new SiteContext('tr', 'x')))->toContain('- Akis cumlesi')->toContain('- Kunye: Deger');
});

it('prints the side notes and caption next to the hero image', function () {
    $media = marketingMedia('panel-hero.png', 64, 48);

    $html = panelSection('hero', ['title' => 'Baslik', 'image' => $media->getKey(), 'notes' => [['title' => 'Kenar notu'], ['title' => '', 'text' => 'Sahipsiz']], 'caption' => 'Gorsel yazisi']);

    expect($html)->toContain('data-notes="true"')->toContain('Kenar notu')->toContain('Gorsel yazisi')->not->toContain('Sahipsiz')->not->toContain('ui-hero-product-note-text');
});

it('feeds the bento points and highlight value, which enlarges the lead cell', function () {
    $data = panelValid('feature_grid', ['items' => [['title' => 'Bir', 'points' => ['Madde'], 'stat' => '42', 'stat_label' => 'Aciklama'], ['title' => 'Iki'], ['title' => 'Uc']]]);

    expect(panelSection('feature_grid', $data))->toContain('Madde')->toContain('ui-section-feature-bento-stat-value')->toContain('Aciklama')->toContain('data-span="hero"')
        ->and(app(BlockRegistry::class)->get('feature_grid')->searchText($data))->toContain('Madde')->toContain('42')->toContain('Aciklama');
});

it('feeds the metrics units, notes and total row', function () {
    $data = panelValid('stats', ['items' => [['value' => '1', 'label' => 'Bir', 'unit' => 'ms', 'note' => 'Satir notu'], ['value' => '2', 'label' => 'Iki']], 'total_label' => 'Toplam', 'total_value' => '3', 'total_note' => 'Toplam notu']);

    expect(panelSection('stats', $data))->toContain('data-mode="ledger"')->toContain('<tfoot>')->toContain('ms')->toContain('Satir notu')->toContain('Toplam notu')
        ->and(app(BlockRegistry::class)->get('stats')->searchText($data))->toContain('Satir notu')->toContain('Toplam notu');
});

it('requires both the label and the value of a total row', function (array $total, string $missing) {
    try {
        panelValid('stats', ['items' => [['value' => '1', 'label' => 'Bir'], ['value' => '2', 'label' => 'Iki']], ...$total]);
        $this->fail('ValidationException bekleniyordu.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($missing);
    }
})->with([
    [['total_label' => 'Toplam'], 'total_value'],
    [['total_value' => '3'], 'total_label'],
    [['total_unit' => 'ms'], 'total_label'],
]);

it('renders the case study strip in every locale and keeps unsafe links out', function (string $locale) {
    $data = panelValid('case_studies', ['cta_label' => 'Tumu', 'cta_url' => '/iletisim/', 'items' => [['title' => 'Vaka', 'client' => 'Musteri', 'metric' => '7', 'url' => '/iletisim/'], ['title' => '<script>x</script>']]]);
    $html = panelSection('case_studies', $data, $locale);

    expect($html)->toContain('data-section="case-study-strip"')->toContain('Vaka')->toContain('Musteri')->toContain('Tumu')
        ->toContain(__('site_sections_marketing.case_studies_heading', [], $locale))->not->toContain('<script>x')
        ->and(panelSection('case_studies', ['items' => [['title' => 'Vaka', 'url' => 'javascript:alert(1)']]]))->not->toContain('javascript:')
        ->and(panelSection('case_studies', []))->toBe('');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('renders the team roster and keeps e-mail addresses out of search and markdown', function (string $locale) {
    $media = marketingMedia('uye.png', 32, 32);
    $data = panelValid('team', ['items' => [['name' => 'Uye Bir', 'role' => 'Gorev', 'department' => 'Birim', 'location' => 'Sehir', 'email' => 'uye@example.org', 'avatar' => $media->getKey()], ['name' => 'Uye Iki', 'role' => 'Gorev']]]);
    $block = app(BlockRegistry::class)->get('team');

    expect(panelSection('team', $data, $locale))->toContain('Uye Bir')->toContain('Birim')->toContain('Sehir')->toContain('mailto:uye@example.org')->toContain('<img')
        ->toContain(__('site_sections_marketing.team_heading', [], $locale))
        ->and($block->searchText($data))->toContain('Uye Iki')->toContain('Birim')->not->toContain('uye@example.org')
        ->and($block->markdown($data, new SiteContext($locale, 'x')))->not->toContain('uye@example.org')
        ->and($block->jsonLd($data, new SiteContext($locale, 'x')))->toBe([])
        ->and(panelSection('team', []))->toBe('');
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('rejects an invalid team e-mail', function () {
    expect(fn () => panelValid('team', ['items' => [['name' => 'Ad', 'role' => 'Gorev', 'email' => 'gecersiz']]]))->toThrow(ValidationException::class);
});

it('prints the chosen social icon and stores links without an icon as plain addresses', function () {
    SiteFixtures::everywhere(PageKind::Home, '');
    $this->actingAs(User::factory()->admin()->create());

    $settings = app(SiteSettings::class);
    $settings->social_links = ['linkedin' => 'https://example.org/l'];
    $settings->save();

    $plain = $this->get('/')->getContent();

    Livewire::test(ManageSiteSettings::class)->call('save')->assertHasNoFormErrors();

    expect(app(SiteSettings::class)->refresh()->social_links)->toBe(['linkedin' => 'https://example.org/l']);

    $settings = app(SiteSettings::class)->refresh();
    $settings->social_links = ['linkedin' => ['url' => 'https://example.org/l', 'icon' => 'heroicon-o-globe-alt']];
    $settings->save();

    Livewire::test(ManageSiteSettings::class)->call('save')->assertHasNoFormErrors();

    expect(app(SiteSettings::class)->refresh()->social_links)->toBe(['linkedin' => ['url' => 'https://example.org/l', 'icon' => 'heroicon-o-globe-alt']]);

    $withIcon = $this->get('/')->getContent();
    $list = fn (string $html): string => Str::betweenFirst($html, 'ui-footer-social"', '</ul>');

    expect($list($plain))->not->toContain('<svg')
        ->and($list($withIcon))->toContain('<svg')->toContain('https://example.org/l');
});

it('drops a bento value description that has no value and blank bullet points', function () {
    $html = panelSection('feature_grid', ['items' => [['title' => 'Bir', 'points' => [''], 'stat_label' => 'Sahipsiz'], ['title' => 'Iki']]]);

    expect($html)->not->toContain('Sahipsiz')->not->toContain('ui-section-feature-bento-points');
});

it('offers outline icons in the block editor under their stored names', function () {
    $select = BlockFieldComponents::component(BlockField::icon('icon'));

    expect($select->getOptions())->toHaveKey('heroicon-o-globe-alt');
});
