<?php

use App\Enums\Cms\RedirectStatus;
use App\Models\Cms\Redirect;
use App\Site\Blocks\BlockRegistry;
use App\Site\Blocks\FaqBlock;
use App\Site\Blocks\StepsBlock;
use App\Site\Rendering\Sections\Content\Support\FaqSchema;
use App\Site\Rendering\SiteContext;
use App\Site\Routing\PathNormalizer;
use App\Site\Routing\RedirectTargetValidator;
use App\Support\Money;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Site\Content\ContentFixtures;

/*
| Site bloklarının ve yönlendirme/yol yardımcılarının denetim sonrası regresyonları: yapısal veri görünen içerikle
| aynı kaynaktan gelir, doğrulama sessizce atılan veriyi reddeder, yönlendirme döngüsü dil kapsamına göre yakalanır.
*/

it('keeps unanswered faq items out of the structured data', function () {
    $group = ContentFixtures::faqGroup('genel', ContentFixtures::everywhere('Genel'), [
        ['question' => ['tr' => 'Cevaplı soru'], 'answer' => ['tr' => '<p>Evet.</p>']],
        ['question' => ['tr' => 'Cevapsız soru'], 'answer' => ['en' => '<p>Only English.</p>']],
    ]);

    $nodes = (new FaqBlock)->jsonLd(['group_id' => $group->getKey()], new SiteContext('tr', 'sss'));

    expect($nodes)->toHaveCount(1)
        ->and(array_column($nodes[0]['mainEntity'], 'name'))->toBe(['Cevaplı soru']);
});

it('keeps a single object mainEntity of a hand written faq node', function () {
    $nodes = app(FaqSchema::class)->consolidate([
        ['@type' => 'FAQPage', 'mainEntity' => ['@type' => 'Question', 'name' => 'Tek soru', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Cevap']]],
    ], 'https://example.test/#page');

    expect($nodes[0]['mainEntity'])->toHaveCount(1)->and($nodes[0]['mainEntity'][0]['name'])->toBe('Tek soru');
});

it('falls back to the section heading for an untitled how-to', function () {
    $nodes = (new StepsBlock)->jsonLd(
        ['as_how_to' => true, 'items' => [['title' => 'Bir', 'text' => 'Ilk adim']]],
        new SiteContext('en', ''),
    );

    expect($nodes[0]['name'])->toBe(__('site_sections_marketing.steps_heading', [], 'en'));
});

it('rejects table rows that carry more cells than the header has columns', function () {
    $block = ContentFixtures::block('table', ['header' => ['A', 'B'], 'rows' => [['cells' => ['1', '2', '3']]]]);

    expect(fn () => app(BlockRegistry::class)->validateBlocks([$block]))->toThrow(ValidationException::class);
    expect(app(BlockRegistry::class)->validateBlocks([ContentFixtures::block('table', ['header' => ['A', 'B'], 'rows' => [['cells' => ['1', '2']]]])]))->toHaveCount(1);
});

it('rejects a hero system map with too many nodes on one side', function () {
    $nodes = array_map(fn (int $i): array => ['map_side' => 'top', 'label' => 'Dugum '.$i], range(1, 6));

    expect(fn () => app(BlockRegistry::class)->validateBlocks([ContentFixtures::block('hero', ['title' => 'Baslik', 'map_nodes' => $nodes])]))
        ->toThrow(ValidationException::class);
});

it('reads only the drawn map nodes into the search text', function () {
    $nodes = array_map(fn (int $i): array => ['map_side' => 'top', 'label' => 'Dugum'.$i], range(1, 6));
    $text = app(BlockRegistry::class)->searchText([ContentFixtures::block('hero', ['title' => 'Baslik', 'map_nodes' => $nodes])]);

    expect($text)->toContain('Dugum5')->not->toContain('Dugum6');
});

it('treats a query only path as the empty path', function () {
    expect(PathNormalizer::normalize('?page=2'))->toBe('')
        ->and(PathNormalizer::normalize('#bolum'))->toBe('')
        ->and(PathNormalizer::normalize('/Iletisim/?a=1#b'))->toBe('iletisim');
});

it('treats a zero padded page number as out of range', function () {
    expect((new SiteContext('tr', 'blog', query: ['page' => '02']))->pageIsOutOfRange())->toBeTrue()
        ->and((new SiteContext('tr', 'blog', query: ['page' => '2']))->pageIsOutOfRange())->toBeFalse();
});

it('detects redirect loops through the locale prefix rules', function (string $scope, string $from, string $target, bool $loops) {
    $redirect = new Redirect(['locale_scope' => $scope, 'from_path' => $from, 'to_url' => $target, 'status_code' => RedirectStatus::MovedPermanently]);
    $assert = fn () => app(RedirectTargetValidator::class)->assertValid($redirect);

    $loops ? expect($assert)->toThrow(InvalidArgumentException::class) : expect($assert)->not->toThrow(InvalidArgumentException::class);
})->with([
    'default locale scope, unprefixed target' => ['tr', 'eski', '/eski/', true],
    'any locale scope, prefixed target' => ['*', 'eski', '/en/eski/', true],
    'prefixed scope, same prefixed target' => ['en', 'eski', '/en/eski/', true],
    'prefixed scope, default locale target' => ['en', 'eski', '/eski/', false],
    'different path' => ['*', 'eski', '/yeni/', false],
]);

it('shares the fraction digit rule between formatting and annual pricing', function () {
    expect(Money::fractionDigits('TRY', 'tr'))->toBe(2)->and(Money::fractionDigits('JPY', 'en'))->toBe(0);
});
