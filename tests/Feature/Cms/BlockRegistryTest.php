<?php

use App\Enums\Cms\BlockSet;
use App\Filament\Forms\Cms\BlockFieldComponents;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\Screenshot;
use App\Site\Blocks\Block;
use App\Site\Blocks\BlockRegistry;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Facades\Lang;
use Illuminate\Validation\ValidationException;

/**
 * Her blok için geçerli örnek durum. Yeni bir blok eklenip buraya örnek yazılmazsa test kırılır:
 * kayıt defterinin "tüm blokları örnek durumla doğrula" güvencesidir.
 *
 * @return array<string, array<string, mixed>>
 */
function blockSamples(): array
{
    $group = FaqGroup::factory()->create();
    $shot = Screenshot::factory()->create();

    $button = ['label' => 'Başla', 'url' => '/tr/iletisim', 'style' => 'primary'];

    return [
        'hero' => ['title' => 'Başlık', 'buttons' => [$button]],
        'section_intro' => ['title' => 'Bölüm'],
        'rich_text' => ['body' => '<h2>Başlık</h2><p>Metin <a href="https://example.test">bağlantı</a></p>'],
        'feature_grid' => ['items' => [['icon' => 'heroicon-o-bolt', 'title' => 'Hızlı'], ['title' => 'Güvenli', 'text' => 'Metin']]],
        'feature_split' => ['title' => 'Bölüm', 'bullets' => ['bir', 'iki'], 'image_position' => 'left'],
        'steps' => ['items' => [['title' => 'Bir', 'text' => 'Metin'], ['title' => 'İki', 'text' => 'Metin']]],
        'stats' => ['items' => [['value' => '99%', 'label' => 'Memnuniyet'], ['value' => '24/7', 'label' => 'Destek']]],
        'screenshot_gallery' => ['screenshot_ids' => [$shot->getKey()]],
        'module_grid' => ['module_keys' => ['crm']],
        'plan_cards' => ['plan_codes' => ['pro']],
        'pricing_table' => ['title' => 'Fiyatlar'],
        'compare_table' => ['title' => 'Karşılaştırma'],
        'faq' => ['group_id' => $group->getKey()],
        'cta_banner' => ['title' => 'Hemen başlayın', 'buttons' => [$button]],
        'testimonial' => ['quote' => 'Harika', 'author_name' => 'Ayşe'],
        'logo_cloud' => ['logos' => [['media' => 1, 'name' => 'A'], ['media' => 2, 'name' => 'B'], ['media' => 3, 'name' => 'C']]],
        'contact_form' => ['form_key' => 'contact'],
        'latest_posts' => ['count' => 3],
        'callout' => ['body' => 'Dikkat'],
        'image' => ['media' => 1, 'alt' => 'Açıklama'],
        'table' => ['header' => ['A', 'B'], 'rows' => [['cells' => ['1', '2']]]],
        'quote' => ['text' => 'Söz'],
        'download' => ['title' => 'Kılavuz', 'media' => 1],
        'legal_notice' => ['variant' => 'impressum'],
        'case_studies' => ['items' => [['title' => 'Vaka']]],
        'team' => ['items' => [['name' => 'Ad', 'role' => 'Görev']]],
    ];
}

beforeEach(fn () => $this->registry = app(BlockRegistry::class));

it('discovers every block class from the blocks directory', function () {
    $keys = array_keys($this->registry->all());

    expect($keys)->toBe(collect(blockSamples())->keys()->sort()->values()->all())
        ->and($keys)->toHaveCount(26)
        ->and($this->registry->get('cta_banner'))->toBeInstanceOf(Block::class)
        ->and($this->registry->get('nope'))->toBeNull();
});

it('validates a sample state for every registered block, in every locale label', function () {
    $samples = blockSamples();

    foreach ($this->registry->all() as $key => $block) {
        expect($samples)->toHaveKey($key);

        $normalized = $block->validate($samples[$key]);

        expect($normalized)->toBeArray()->and($normalized['background'])->toBe('default')->and($normalized['spacing'])->toBe('md');

        foreach (array_keys(config('locales.supported')) as $locale) {
            expect(trans('cms.blocks.'.$key, [], $locale))->not->toBe('cms.blocks.'.$key);
        }

        expect($block->icon())->toStartWith('heroicon-')
            ->and($block->sets())->not->toBeEmpty();
    }
});

it('drops unknown keys and fills defaults', function () {
    $data = $this->registry->get('callout')->validate(['body' => 'Metin', 'evil' => 'x']);

    expect($data)->not->toHaveKey('evil')->and($data['variant'])->toBe('info');
});

it('rejects invalid values with field level errors', function () {
    $block = $this->registry->get('feature_grid');

    expect(fn () => $block->validate(['items' => [['title' => 'tek']]]))->toThrow(ValidationException::class);

    try {
        $block->validate(['columns' => '9', 'items' => [['title' => 'A', 'icon' => 'bolt'], ['title' => '']]]);
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toContain('columns', 'items.0.icon', 'items.1.title');
    }
});

it('only accepts safe link targets', function (string $url, bool $ok) {
    $state = ['title' => 'T', 'buttons' => [['label' => 'Git', 'url' => $url]]];
    $call = fn () => $this->registry->get('cta_banner')->validate($state);

    $ok ? expect($call())->toBeArray() : expect($call)->toThrow(ValidationException::class);
})->with([
    ['/tr/iletisim', true],
    ['#bolum', true],
    ['https://example.test/x', true],
    ['mailto:info@example.test', true],
    ['tel:+905550000000', true],
    ['javascript:alert(1)', false],
    ['data:text/html;base64,AAAA', false],
    ['//evil.test', false],
    ['ftp://example.test', false],
]);

it('validates the anchor and visibility window', function () {
    $block = $this->registry->get('quote');

    expect(fn () => $block->validate(['text' => 'x', 'anchor' => 'Bad Anchor']))->toThrow(ValidationException::class)
        ->and(fn () => $block->validate(['text' => 'x', 'visible_from' => '2026-12-10', 'visible_until' => '2026-12-01']))->toThrow(ValidationException::class)
        ->and($block->validate(['text' => 'x', 'visible_until' => '2026-12-01']))->toBeArray();
});

it('sanitizes rich text on validation', function () {
    $data = $this->registry->get('rich_text')->validate(['body' => '<p>Merhaba <img src=x onerror=alert(1)><a href="javascript:evil()">x</a><script>bad()</script></p>']);

    expect($data['body'])->toContain('Merhaba')
        ->not->toContain('onerror')->not->toContain('javascript:')->not->toContain('<script');
});

it('validates block lists, collecting errors by position', function () {
    $blocks = [
        ['type' => 'hero', 'data' => ['title' => 'Bir']],
        ['type' => 'hero', 'data' => ['title' => 'İki']],
        ['type' => 'unknown', 'data' => []],
        ['type' => 'callout', 'data' => []],
    ];

    try {
        $this->registry->validateBlocks($blocks);
        $this->fail('ValidationException bekleniyordu.');
    } catch (ValidationException $exception) {
        expect(array_keys($exception->errors()))->toBe(['blocks.1.type', 'blocks.2.type', 'blocks.3.data.body']);
    }
});

it('accepts filament keyed block state and returns a list', function () {
    $result = $this->registry->validateBlocks([
        'a1b2' => ['type' => 'quote', 'data' => ['text' => 'Bir']],
        'c3d4' => ['type' => 'quote', 'data' => ['text' => 'İki']],
    ]);

    expect(array_is_list($result))->toBeTrue()->and($result)->toHaveCount(2);
});

it('restricts blocks to their sets', function () {
    $blocks = [['type' => 'pricing_table', 'data' => []]];

    expect(fn () => $this->registry->validateBlocks($blocks, BlockSet::Post))->toThrow(ValidationException::class)
        ->and($this->registry->validateBlocks($blocks, BlockSet::Pricing))->toHaveCount(1)
        ->and(array_keys($this->registry->forSet(BlockSet::Legal)))->toContain('legal_notice', 'rich_text')->not->toContain('hero')
        ->and(array_keys($this->registry->forSet(BlockSet::Pricing)))->toContain('pricing_table', 'compare_table');
});

it('extracts plain text and markdown, skipping unknown blocks', function () {
    $blocks = [
        ['type' => 'section_intro', 'data' => ['title' => 'Merhaba', 'text' => 'Dünya']],
        ['type' => 'rich_text', 'data' => ['body' => '<h2>Alt başlık</h2><p>Bir <strong>kalın</strong> <a href="/x">bağlantı</a></p><ul><li>madde</li></ul>']],
        ['type' => 'steps', 'data' => ['items' => [['title' => 'Bir', 'text' => 'Adım']]]],
        ['type' => 'removed_block', 'data' => ['title' => 'yok']],
    ];

    expect($this->registry->searchText($blocks))->toContain('Merhaba')->toContain('Alt başlık')->toContain('kalın')->not->toContain('yok')
        ->and($this->registry->markdown($blocks, new SiteContext('tr', '')))->toContain('## Merhaba')->toContain('## Alt başlık')->toContain('**kalın**')->toContain('[bağlantı](/x)')->toContain('- madde')->toContain('- Bir: Adım');
});

it('emits FAQPage structured data per language', function () {
    $group = FaqGroup::factory()->create();
    $group->items()->create(['question' => ['tr' => 'Nedir?', 'de' => 'Was ist das?'], 'answer' => ['tr' => '<p>Bir ürün.</p>', 'de' => '<p>Ein Produkt.</p>'], 'sort_order' => 1]);
    $group->items()->create(['question' => ['tr' => 'Gizli?'], 'answer' => ['tr' => 'x'], 'sort_order' => 2, 'is_active' => false]);
    $group->items()->create(['question' => ['tr' => 'Sadece TR'], 'answer' => ['tr' => 'y'], 'sort_order' => 3]);

    $block = $this->registry->get('faq');
    $state = ['group_id' => $group->getKey()];

    $node = $block->jsonLd($state, new SiteContext('de', ''));

    expect($node[0]['@type'])->toBe('FAQPage')
        ->and($node[0]['mainEntity'][0]['acceptedAnswer']['text'])->toBe('Ein Produkt.')
        ->and($block->jsonLd(['group_id' => 999], new SiteContext('de', '')))->toBe([]);
});

it('builds an editor field with a translated label for every block field in every language', function (string $locale) {
    app()->setLocale($locale);

    foreach ($this->registry->all() as $block) {
        expect(BlockFieldComponents::forBlock($block))->not->toBeEmpty()
            ->and($block->label())->not->toStartWith('cms.');

        $fields = $block->schema();

        while ($field = array_shift($fields)) {
            expect(Lang::has('cms_panel.block_fields.'.$field->name, $locale, false))->toBeTrue("{$locale}: {$field->name}");
            $fields = [...$fields, ...$field->children];
        }
    }
})->with(['tr', 'en', 'de', 'fr', 'nl']);
