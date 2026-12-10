<?php

use App\Enums\Monitoring\HealthState;
use App\Services\Comms\LocalizedLabels;
use App\Services\Comms\PlaceholderEngine;
use App\Services\Comms\RenderMode;
use App\Support\Money;
use Illuminate\Support\Carbon;

beforeEach(function () {
    $this->engine = new PlaceholderEngine;
});

it('replaces known variables and blanks unknown ones', function () {
    $text = $this->engine->render('Hello {{ customer.name }} / {{ secret.value }}', ['customer' => ['name' => 'Ada'], 'secret.value' => 'x'], 'en', RenderMode::Plain, ['customer.name']);

    expect($text)->toBe('Hello Ada / ');
});

it('accepts dotted flat keys as well as nested arrays', function () {
    expect($this->engine->render('{{ a.b }}|{{ c.d }}', ['a.b' => '1', 'c' => ['d' => '2']], 'en', RenderMode::Plain, ['a.b', 'c.d']))->toBe('1|2');
});

it('escapes values for html and strips tags for plain text', function () {
    $data = ['name' => '<img src=x onerror=alert(1)>'];

    expect($this->engine->render('{{ name }}', $data, 'en', RenderMode::Html, ['name']))->toBe('&lt;img src=x onerror=alert(1)&gt;')
        ->and($this->engine->render('{{ name }}', $data, 'en', RenderMode::Plain, ['name']))->toBe('');
});

it('never evaluates expressions, blade or php syntax', function (string $payload) {
    $out = $this->engine->render($payload, ['x' => 'v'], 'en', RenderMode::Html, ['x']);

    expect($out)->toBe($payload);
})->with([
    'arithmetic' => '{{ 7*7 }}',
    'blade echo' => '{!! system("id") !!}',
    'php tag' => '<?php echo 1; ?>',
    'call' => '{{ phpinfo() }}',
    'blade directive' => '@php echo 1 @endphp',
]);

it('flattens line breaks and control characters in values', function () {
    $out = $this->engine->render('{{ v }}', ['v' => "a\r\nBcc: x@evil.test\x00b"], 'en', RenderMode::Plain, ['v']);

    expect($out)->toBe('a Bcc: x@evil.test b');
});

it('formats money and dates in the recipient language', function () {
    $data = ['amount' => new Money('1234.5000', 'EUR'), 'at' => Carbon::parse('2026-12-31 14:30:00'), 'iso' => '2026-12-31 14:30:00'];
    $allowed = ['amount', 'at', 'iso'];

    expect($this->engine->render('{{ money:amount }}', $data, 'de', RenderMode::Plain, $allowed))->toContain('1.234,50')
        ->and($this->engine->render('{{ date:at }}', $data, 'en', RenderMode::Plain, $allowed))->toBe('12/31/2026')
        ->and($this->engine->render('{{ date:at }}', $data, 'tr', RenderMode::Plain, $allowed))->toBe('31.12.2026')
        ->and($this->engine->render('{{ datetime:at }}', $data, 'nl', RenderMode::Plain, $allowed))->toBe('31-12-2026 14:30')
        ->and($this->engine->render('{{ datetime:iso }}', $data, 'fr', RenderMode::Plain, $allowed))->toBe('31/12/2026 14:30')
        ->and($this->engine->render('{{ money:iso }}', $data, 'en', RenderMode::Plain, $allowed))->toBe('');
});

it('lists unknown placeholders for template validation', function () {
    expect($this->engine->unknownPaths('{{ a }} {{ date:b }} {{ c.d }}', ['a']))->toBe(['b', 'c.d']);
});

it('writes day counts in the recipient language with singular and plural forms', function (string $locale, int $days, string $expected) {
    expect($this->engine->render('{{ days:left }}', ['left' => (string) $days], $locale, RenderMode::Plain, ['left']))->toBe($expected);
})->with([
    'en singular' => ['en', 1, '1 day'],
    'en plural' => ['en', 5, '5 days'],
    'de singular' => ['de', 1, '1 Tag'],
    'de plural (dative)' => ['de', 5, '5 Tagen'],
    'fr singular' => ['fr', 1, '1 jour'],
    'fr zero is singular' => ['fr', 0, '0 jour'],
    'nl plural' => ['nl', 3, '3 dagen'],
    'tr single form' => ['tr', 1, '1 gün'],
]);

it('blanks the day helper for non-numeric values', function () {
    expect($this->engine->render('{{ days:left }}', ['left' => 'soon'], 'en', RenderMode::Plain, ['left']))->toBe('');
});

it('translates label lists in the recipient language instead of the sending process language', function () {
    $labels = new LocalizedLabels([HealthState::Down, null]);
    $render = fn (string $locale): string => $this->engine->render('{{ summary }}', ['summary' => $labels], $locale, RenderMode::Plain, ['summary']);

    expect($render('en'))->toBe(__('monitoring.states.down', [], 'en'))
        ->and($render('tr'))->toBe(__('monitoring.states.down', [], 'tr'))
        ->and($render('en'))->not->toBe($render('tr'));
});
