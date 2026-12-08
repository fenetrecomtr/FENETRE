<?php

use App\Support\DesignSystem\SectionItems;
use Illuminate\Support\Facades\Blade;

/*
| Eksik veri ilkesi: zorunlu anahtarı boş öğe atılır, hiç öğe kalmazsa bölüm basılmaz (500 yok, boş başlık yok).
*/

it('drops items that are not arrays or miss a required key', function () {
    $kept = SectionItems::keep([['title' => 'A'], ['title' => ''], 'text', ['text' => 'no title'], ['title' => 'B']], ['title']);

    expect($kept)->toBe([['title' => 'A'], ['title' => 'B']]);
});

it('returns an empty list for missing input', function () {
    expect(SectionItems::keep(null, ['title']))->toBe([])
        ->and(SectionItems::keep([]))->toBe([]);
});

it('renders no section when every item is incomplete', function (string $name, string $attributes) {
    $html = Blade::render("<x-ui.section.{$name} title=\"Title\" {$attributes} />");

    expect(trim($html))->toBe('');
})->with([
    'services-index' => ['services-index', ':items="[[\'description\' => \'x\']]"'],
    'feature-bento' => ['feature-bento', ':items="[[\'icon\' => \'bolt\']]"'],
    'process-rail' => ['process-rail', ':steps="[[\'meta\' => \'x\']]"'],
    'metrics-ledger' => ['metrics-ledger', ':rows="[[\'value\' => 1]]"'],
    'pricing-compare' => ['pricing-compare', ':plans="[[\'name\' => \'x\']]"'],
    'case-study-strip' => ['case-study-strip', ':cases="[[\'client\' => \'c\']]"'],
    'testimonial-stack' => ['testimonial-stack', ':items="[[\'name\' => \'c\']]"'],
    'logo-wall-marquee' => ['logo-wall-marquee', ':items="[[\'href\' => \'x\']]"'],
    'stats-band' => ['stats-band', ':items="[[\'value\' => 1]]"'],
    'changelog' => ['changelog', ':releases="[[\'date\' => \'x\']]"'],
]);

it('sanitizes answers of the faq split in html mode', function () {
    $items = [['question' => 'Q', 'answer' => '<p>ok</p><script>alert(1)</script><img src="x" onerror="alert(2)">']];
    $html = Blade::render('<x-ui.section.faq-split title="FAQ" :items="$items" html />', ['items' => $items]);

    expect($html)->toContain('<p>ok</p>')
        ->not->toContain('<script')
        ->not->toContain('onerror');
});
