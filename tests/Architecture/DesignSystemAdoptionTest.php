<?php

use App\Support\DesignSystem\AdoptionReport;
use App\Support\DesignSystem\ComponentAttributeGuard;
use App\Support\DesignSystem\ComponentManifest;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\ViewException;
use Tests\Support\ProjectFiles;

/*
| Tasarım sistemi benimsenmesi: ürünün her herkese açık yüzeyi tasarım sistemiyle (DS) çizilir; istisna yoktur.
| İlke: varsayılan REDDET. Kapsam, izinli küme değil kara listeden türer: `resources/views/**` içindeki her yeni dizin ve dosya
| kendiliğinden taranır; yalnız yönetim paneli ve DS'nin kendi dosyaları dışarıdadır (`ADOPTION_NOT_PRODUCT`).
|
| Kurallar (hata iletisindeki kod):
|   R1  ham etkileşim/veri etiketi yasak (`button`, `input`, `table`, `img`, `a` ...); ilgili `x-ui.*` bileşeni kullanılır
|   R2  `style=` özniteliği ve `<style>` bloğu yasak
|   R3  ham renk yasak (hex, rgb(), hsl(), oklch(), beyaz/siyah sözcüğü): görünümde ve betikte token okunur
|   R4  sınıf adı yalnız DS'de tanımlı `ui-*`, sayfa dosyasında tanımlı sayfa öneki ya da bağımsız yüzey öneki (`sys-`) olabilir;
|       bileşen iç yardımcıları (`hit-area`, `press`, `chrome`, `type-*`) ve yardımcı sınıf taklidi (`flex`, `p-4` ...) yasak
|   R5  sayfa CSS'i yalnız yerleşim (`DesignSystemRulesTest`'te)
|   R6  bileşen CSS'i primitive katmanı okumaz; süre yalnız token
|   R7  DS betiği doğrudan `style` yazmaz; yalnız `--ui-*` değişkeni yazar; HTML ataması izin tablosundadır
|   R8  `!important` bütçesi: tablodaki sayıyı aşan kullanım yasak
|   R10 `data-*` söz dağarcığı: DS'nin tanıdığı değerler dışında değer yazılamaz (yazım hatası boşluğu sessizce yok eder)
|   R11 `<x-ui.*>` çağrısı: bilinmeyen nitelik/bileşen ve sözleşme dışı sabit değer (yazım hatası) yasak
|   R12 PHP, DS işaretlemesi (`class="ui-..."`) üretmez; üretenler izin tablosundadır
|   R13 çalışma zamanı hesaplanmış stil denetimi: `e2e/specs/44-ds-adoption.spec.js`
|
| İstisnalar `ADOPTION_EXCEPTIONS` tablosunda dosya + kural + gerekçeyle yazılır; bayat istisna (artık ihlal yok) testi kırar, böylece tablo yalnız küçülür.
*/

/** Ürün olmayan görünümler (yönetim paneli ve DS'nin kendisi): tarama dışı. Kümenin tek kaynağı `AdoptionReport`tur. */
const ADOPTION_NOT_PRODUCT = AdoptionReport::NOT_PRODUCT;

/** Dosya (ya da dizin öneki) => [kural kodları, gerekçe]. Tek kaynak `AdoptionReport`tur. */
const ADOPTION_EXCEPTIONS = AdoptionReport::EXCEPTIONS;

/**
 * `!important` bütçesi: dosya => tam sayı (azalan kullanım bütçeyi küçültür). Yeni kullanım için burada gerekçeli artış gerekir.
 * `resources/js/pwa/pwa.css`: `prefers-reduced-motion` bloğu animasyon ve geçiş süresini her kuralın üstünde sıfırlamak zorundadır;
 * `resources/views/site/mail/theme.css`: e-posta istemcileri gövde genişliğini kendi kurallarıyla ezer (bağımsız yüzey).
 */
const ADOPTION_IMPORTANT_BUDGET = [
    'resources/css/ds/base.css' => 5, 'resources/css/ds/components/content-blocks.css' => 1, 'resources/css/ds/components/data.css' => 2,
    'resources/css/ds/components/primitives.css' => 2, 'resources/js/pwa/pwa.css' => 8, 'resources/views/site/mail/theme.css' => 1, 'resources/css/ds/components/print.css' => 7, 'public/errors/errors.css' => 1,
];

/** HTML'de doğrudan yazılamayan etiketler (DS bileşenleri vardır). */
const ADOPTION_RAW_TAGS = AdoptionReport::RAW_TAGS;

/** Sayfa dosyası ön ekleri (`entries/site-*.css`) ve bağımsız yüzey ön eki; sınıf yalnız ilgili CSS dosyasında tanımlıysa geçerlidir. */
const ADOPTION_PAGE_PREFIXES = '/^(account|blog|site|status|checkout|support|sys|error)-/';

/** Bileşen içi yardımcılar: yalnız `components/ui` içinde kullanılır, görünümde bileşenin prop'u (örn. `hit`) karşılar. */
const ADOPTION_INTERNAL_CLASSES = '/^(hit-area|press|chrome|type-[a-z]+|h-control-.+|size-icon-.+)$/';

/** Yardımcı sınıf (Tailwind) taklidi. */
const ADOPTION_UTILITY_CLASS = '/^(?:flex|grid|block|inline|inline-block|inline-flex|hidden|p[xytblr]?-\d.*|m[xytblr]?-\d.*|gap-.+|space-[xy]-.+|w-.+|h-.+|text-(?:xs|sm|base|lg|xl|\d.*|left|right|center|gray|red|green|blue|white|black).*|font-.+|bg-.+|border.*|rounded.*|shadow.*|dark:.+|sm:.+|md:.+|lg:.+|items-.+|justify-.+)$/';

/** HTML ataması (`innerHTML`) yapan DS/giriş betikleri: sunucu parçası ya da `<template>` ayrıştırma (kullanıcı verisi atanmaz). */
const ADOPTION_HTML_ASSIGNMENT = ['resources/js/entries/site-checkout.js', 'resources/js/ds/overlays.js'];

/** DS işaretlemesi (`class="ui-..."`) üreten PHP dosyaları. */
const ADOPTION_PHP_MARKUP = [
    'app/Site/Rendering/Sections/Content/Support/RichContent.php' => 'Panelden gelen zengin metindeki tabloyu kaydırma kabına sarar (DOM işleme; Blade yok)',
];

/** Geçişli (her etikete geçen) HTML nitelikleri: bileşen sözleşmesinde olmayan ama geçerli olanlar. */
const ADOPTION_HTML_ATTRIBUTES = [
    'id', 'class', 'role', 'tabindex', 'title', 'lang', 'dir', 'hidden', 'translate', 'name', 'value', 'type', 'href', 'target', 'rel', 'for', 'form',
    'placeholder', 'autocomplete', 'autocapitalize', 'autocorrect', 'autofocus', 'spellcheck', 'inputmode', 'enterkeyhint', 'required', 'disabled',
    'readonly', 'checked', 'selected', 'multiple', 'min', 'max', 'step', 'minlength', 'maxlength', 'pattern', 'rows', 'cols', 'accept', 'capture',
    'list', 'novalidate', 'method', 'action', 'enctype', 'open', 'loading', 'decoding', 'fetchpriority', 'width', 'height', 'src', 'srcset', 'sizes',
    'alt', 'download', 'hreflang', 'referrerpolicy', 'crossorigin', 'colspan', 'rowspan', 'scope', 'headers', 'datetime', 'cite', 'itemprop',
    'itemscope', 'itemtype', 'formnovalidate', 'draggable', 'contenteditable', 'wire', 'tag', 'label',
];

/** @return list<string> Ürün görünümleri: `resources/views/**` eksi `ADOPTION_NOT_PRODUCT`. */
function adoptionViews(): array
{
    return array_values(array_filter(
        ProjectFiles::in(['resources/views'], ['php']),
        fn (string $file): bool => ! ProjectFiles::under($file, ADOPTION_NOT_PRODUCT),
    ));
}

/** Dosyanın istisna kuralları (yoksa boş). */
function adoptionExempt(string $file): array
{
    foreach (ADOPTION_EXCEPTIONS as $path => [$rules]) {
        if (ProjectFiles::under($file, [$path])) {
            return $rules;
        }
    }

    return [];
}

/** Karakterleri boşlukla değiştirir, satır sonlarını korur: satır numaraları kaymaz. */
function adoptionBlank(string $text): string
{
    return (string) preg_replace('/[^\n]/', ' ', $text);
}

/** Blade yorumu, HTML yorumu, `@php` blokları, betikler ve `{{ }}` / `{!! !!}` ifadeleri ayıklanmış kaynak (satır numaraları korunur). */
function adoptionSource(string $file): string
{
    return (string) preg_replace_callback(
        ['/\{\{--.*?--\}\}/s', '/<!--.*?-->/s', '/@php\b.*?@endphp/s', '/<script\b.*?<\/script>/is', '/\{\{.*?\}\}/s', '/\{!!.*?!!\}/s'],
        fn (array $match): string => adoptionBlank($match[0]),
        ProjectFiles::read($file),
    );
}

/** @return list<string> "satır <etiket>" ihlalleri (`type="hidden"` girdi ve bileşen etiketleri hariç). */
function adoptionRawTags(string $source): array
{
    preg_match_all('/<('.ADOPTION_RAW_TAGS.')(?=[\s>\/])([^>]*)/i', $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $found = [];

    foreach ($matches as $match) {
        $tag = strtolower($match[1][0]);

        if ($tag === 'input' && preg_match('/(?:^|\s)type\s*=\s*["\']hidden["\']/i', $match[2][0]) === 1) {
            continue;
        }

        $found[] = (substr_count($source, "\n", 0, $match[0][1]) + 1).' <'.$tag.'>';
    }

    return $found;
}

/** Satır içi stil: `style=` / `:style=` özniteliği, `@style(...)` yönergesi ya da `<style>` bloğu. */
function adoptionInlineStyle(string $source): bool
{
    return preg_match('/(?<![\w:-])style\s*=\s*["\']|(?<![\w-])(?:x-bind)?:style\s*=|@style\s*\(|<style\b/i', $source) === 1;
}

/**
 * Ham renk: hex, işlevli renk gösterimi ya da beyaz/siyah sözcüğü (HTML sayısal karakter başvuruları renk değildir).
 *
 * @return list<string>
 */
function adoptionColors(string $source): array
{
    preg_match_all('/(?<![&\w])#(?:[0-9a-fA-F]{8}|[0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b|\b(?:rgba?|hsla?|oklch|oklab)\(|(?<![\w-])(?:text|bg|border|fill|stroke)-(?:white|black)(?![\w-])|(?:color|background)\s*:\s*(?:white|black)\b/', $source, $matches);

    return $matches[0];
}

/** Sınıf tanımı bulunan CSS dosyalarından `.sinif` adları. @return array<string, true> */
function adoptionDefinedClasses(array $files): array
{
    $defined = [];

    foreach ($files as $file) {
        preg_match_all('/\.([a-z][a-z0-9-]*)/', (string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read($file)), $matches);

        foreach ($matches[1] as $class) {
            $defined[$class] = true;
        }
    }

    return $defined;
}

/**
 * Görünümdeki `class="..."` ve `@class([...])` değerlerinden sabit sınıf adları (ifadeler atılır).
 *
 * @return list<string>
 */
function adoptionClassNames(string $source): array
{
    $names = [];

    preg_match_all('/(?<![\w:-])class\s*=\s*"([^"]*)"/', $source, $attributes);

    foreach ($attributes[1] as $value) {
        $value = (string) preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', '', $value);
        array_push($names, ...(preg_split('/\s+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) ?: []));
    }

    preg_match_all('/@class\(\[(.*?)\]\)/s', $source, $directives);

    foreach ($directives[1] as $list) {
        preg_match_all('/\'([^\']+)\'\s*(?:=>|,|$)/m', $list, $strings);

        foreach ($strings[1] as $string) {
            array_push($names, ...(preg_split('/\s+/', trim($string), -1, PREG_SPLIT_NO_EMPTY) ?: []));
        }
    }

    return $names;
}

/**
 * Sınıf adı ihlalleri (R4).
 *
 * @param  array<string, true>  $designClasses  DS'de tanımlı sınıflar
 * @param  array<string, true>  $pageClasses  sayfa ve bağımsız yüzey CSS'inde tanımlı sınıflar
 * @return list<string>
 */
function adoptionClassViolations(string $source, array $designClasses, array $pageClasses): array
{
    $violations = [];

    foreach (array_unique(adoptionClassNames($source)) as $name) {
        $reason = match (true) {
            str_starts_with($name, 'ui-') => isset($designClasses[$name]) ? null : 'DS\'de tanımsız ui-* sınıfı',
            preg_match(ADOPTION_INTERNAL_CLASSES, $name) === 1 => 'bileşen iç yardımcısı (bileşen prop\'unu kullanın)',
            preg_match(ADOPTION_UTILITY_CLASS, $name) === 1 => 'yardımcı sınıf taklidi (DS bileşeni/yerleşimi kullanın)',
            preg_match(ADOPTION_PAGE_PREFIXES, $name) === 1 => isset($pageClasses[$name]) ? null : 'sayfa CSS\'inde tanımsız sayfa sınıfı',
            default => 'DS, sayfa ya da bağımsız yüzey CSS\'inde tanımsız sınıf',
        };

        if ($reason !== null) {
            $violations[] = "\"{$name}\": {$reason}";
        }
    }

    return $violations;
}

/**
 * `data-*` söz dağarcığı: DS stillerinin `[data-ad="değer"]` seçicilerinden ad => izinli değerler.
 *
 * @return array<string, array<string, true>>
 */
function adoptionDataVocabulary(): array
{
    $vocabulary = [];

    foreach (ProjectFiles::in(['resources/css/ds', 'resources/css/entries'], ['css']) as $file) {
        preg_match_all('/\[data-([a-z-]+)(?:[~|^$*]?=["\']?([^"\'\]]+)["\']?)?\]/', ProjectFiles::read($file), $matches, PREG_SET_ORDER);

        foreach ($matches as $match) {
            if (($match[2] ?? '') !== '') {
                $vocabulary[$match[1]][$match[2]] = true;
            }
        }
    }

    return $vocabulary;
}

/**
 * Söz dağarcığındaki bir `data-*` özniteliğine yazılmış, tanınmayan sabit değerler.
 *
 * @param  array<string, array<string, true>>  $vocabulary
 * @return list<string>
 */
function adoptionDataViolations(string $source, array $vocabulary): array
{
    preg_match_all('/(?<![\w:-])data-([a-z-]+)\s*=\s*"([^"{]*)"/', $source, $matches, PREG_SET_ORDER);

    return array_values(array_unique(array_filter(array_map(
        fn (array $match): ?string => isset($vocabulary[$match[1]]) && trim($match[2]) !== '' && ! isset($vocabulary[$match[1]][$match[2]])
            ? "data-{$match[1]}=\"{$match[2]}\" (izinli: ".implode(' | ', array_keys($vocabulary[$match[1]])).')'
            : null,
        $matches,
    ))));
}

/**
 * `<x-ui.ad ...>` çağrıları: [bileşen, [nitelik => değer|null], satır]. Süslü ifadeler ve tırnaklı değerler tek parça sayılır.
 *
 * @return list<array{0: string, 1: array<string, string|null>, 2: int}>
 */
function adoptionComponentCalls(string $source): array
{
    $calls = [];
    $length = strlen($source);

    for ($offset = 0; ($start = strpos($source, '<x-ui.', $offset)) !== false; $offset = $start + 1) {
        $cursor = $start + 6;
        $quote = null;

        while ($cursor < $length) {
            $char = $source[$cursor];

            if ($quote === null && ($char === '>')) {
                break;
            }

            if ($char === '"' || $char === "'") {
                $quote = $quote === $char ? null : ($quote ?? $char);
            } elseif (substr($source, $cursor, 2) === '{{' || substr($source, $cursor, 3) === '{!!') {
                $cursor = (int) strpos($source, $source[$cursor + 1] === '!' ? '!!}' : '}}', $cursor) + 1;
            }

            $cursor++;
        }

        $tag = substr($source, $start + 1, $cursor - $start - 1);

        if (preg_match('/^(x-ui\.[a-z0-9.\-]+)(.*)$/s', rtrim($tag, "/ \n\t"), $parts) !== 1) {
            continue;
        }

        $attributes = [];
        // Önce çıplak ifadeler (`{{ $attributes }}` yayılımı) atlanır; sonra nitelik adı ve (varsa) tırnaklı değer okunur.
        preg_match_all('/\{\{.*?\}\}|\{!!.*?!!\}|([^\s=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'))?/s', $parts[2], $found, PREG_SET_ORDER);

        foreach ($found as $attribute) {
            if (($attribute[1] ?? '') === '') {
                continue;
            }

            $attributes[$attribute[1]] = ($attribute[2] ?? '') !== '' ? $attribute[2] : (($attribute[3] ?? '') !== '' ? $attribute[3] : null);
        }

        $calls[] = [$parts[1], $attributes, substr_count($source, "\n", 0, $start) + 1];
    }

    return $calls;
}

/** @return list<string> Bileşen çağrısı ihlalleri: bilinmeyen bileşen, bilinmeyen nitelik, sözleşme dışı sabit değer. */
function adoptionCallViolations(string $source, ComponentManifest $manifest): array
{
    $violations = [];

    foreach (adoptionComponentCalls($source) as [$name, $attributes, $line]) {
        $path = 'resources/views/components/ui/'.str_replace('.', '/', substr($name, 5));

        if (str_starts_with($name, 'x-ui.styleguide.')) {
            continue;
        }

        if (! is_file(base_path($path.'.blade.php')) && ! is_file(base_path($path.'/index.blade.php'))) {
            $violations[] = "{$line} {$name}: böyle bir bileşen yok";

            continue;
        }

        $contract = $manifest->find($name);

        if ($contract === null) {
            continue;
        }

        foreach ($attributes as $attribute => $value) {
            $bare = ltrim($attribute, ':');
            $prop = $contract->prop(Str::camel($bare));

            if ($prop === null) {
                $passes = in_array($bare, ADOPTION_HTML_ATTRIBUTES, true)
                    || preg_match('/^(?:data-.+|aria-.+|wire:.+|x-.+|@.+)$/', $bare) === 1
                    || str_starts_with($bare, 'x-');

                if (! $passes) {
                    $violations[] = "{$line} {$name}: bilinmeyen nitelik \"{$attribute}\" (özellikler: ".implode(', ', array_map(fn ($p): string => $p->name, $contract->props)).')';
                }

                continue;
            }

            if ($prop->allowed !== [] && ! str_starts_with($attribute, ':') && $value !== null && ! str_contains($value, '{{') && ! in_array($value, $prop->allowed, true)) {
                $violations[] = "{$line} {$name}: {$attribute}=\"{$value}\" sözleşmede yok (izinli: ".implode(' | ', $prop->allowed).')';
            }
        }
    }

    return $violations;
}

/** JS kaynağından yorumlar atılmış hali. */
function adoptionScript(string $file): string
{
    return (string) preg_replace(['#/\*.*?\*/#s', '#(?<![:\'"`])//[^\n]*#'], '', ProjectFiles::read($file));
}

/** @return list<string> DS betiği ihlalleri: doğrudan stil yazımı, `--ui-*` dışı değişken, ham renk. */
function adoptionScriptViolations(string $source): array
{
    $violations = [];

    if (preg_match('/\.style\.(?!setProperty\b|removeProperty\b|getPropertyValue\b)[a-zA-Z]+\s*=(?!=)/', $source) === 1) {
        $violations[] = 'doğrudan stil yazımı (.style.x =): CSS değişkeni yazın (`setProperty(\'--ui-...\')`)';
    }

    preg_match_all('/setProperty\(\s*[\'"]([^\'"]+)[\'"]/', $source, $names);

    foreach ($names[1] as $name) {
        if (! str_starts_with($name, '--ui-')) {
            $violations[] = "setProperty('{$name}'): yalnız `--ui-*` ölçüm değişkenleri yazılır";
        }
    }

    foreach (adoptionColors($source) as $color) {
        $violations[] = "ham renk {$color}";
    }

    if (preg_match('/(?:className\s*=|classList\.(?:add|toggle)\()[^;\n]*[\'"`]ui-/', $source) === 1) {
        $violations[] = 'betik DS sınıfı yazıyor: işaretleme sunucudan gelir';
    }

    return $violations;
}

it('writes no raw interactive or data tag in product views (R1)', function (): void {
    $violations = [];

    foreach (adoptionViews() as $file) {
        if (in_array('R1', adoptionExempt($file), true)) {
            continue;
        }

        foreach (adoptionRawTags(adoptionSource($file)) as $hit) {
            $violations[] = "{$file}:{$hit}";
        }
    }

    expect($violations)->toBe([], "[R1] ham HTML etiketi: ilgili x-ui.* bileşenini kullanın; yoksa önce DS'ye ekleyin (../docs/website-tasarim-sistemi.md).\n".implode("\n", $violations));
});

it('detects a raw button (rule self-check R1)', function (): void {
    $source = "<div>\n<button class=\"ui-button\">x</button>\n<input type=\"hidden\" name=\"a\">\n<x-ui.button>y</x-ui.button>\n<abbr>z</abbr>\n</div>";

    expect(adoptionRawTags($source))->toBe(['2 <button>'])
        ->and(adoptionRawTags("<input\n type=\"text\">"))->toBe(['1 <input>'])
        ->and(adoptionRawTags('<form method="post">'))->toBe(['1 <form>'])
        ->and(adoptionRawTags('<input data-type="hidden" name="a">'))->toBe(['1 <input>'])
        ->and(adoptionRawTags('<input type="hidden" name="a">'))->toBe([]);
});

it('writes no inline style in product views (R2)', function (): void {
    foreach (adoptionViews() as $file) {
        if (! in_array('R2', adoptionExempt($file), true)) {
            expect(adoptionInlineStyle(adoptionSource($file)))->toBeFalse("[R2] satır içi stil: token tabanlı DS sınıfı/özniteliği kullanın: {$file}");
        }
    }
});

it('detects inline style (rule self-check R2)', function (): void {
    expect(adoptionInlineStyle('<p style="margin:0">'))->toBeTrue()
        ->and(adoptionInlineStyle('<style>p{}</style>'))->toBeTrue()
        ->and(adoptionInlineStyle('<p :style="a">'))->toBeTrue()
        ->and(adoptionInlineStyle('<p x-bind:style="a">'))->toBeTrue()
        ->and(adoptionInlineStyle('@style([\'a\'])'))->toBeTrue()
        ->and(adoptionInlineStyle('<p data-style="a" wire:style="b">'))->toBeFalse();
});

it('writes no raw colour in product views (R3)', function (): void {
    foreach (adoptionViews() as $file) {
        if (! in_array('R3', adoptionExempt($file), true)) {
            expect(adoptionColors(adoptionSource($file)))->toBe([], "[R3] ham renk: token değişkeni okuyun: {$file}");
        }
    }
});

it('detects a raw colour (rule self-check R3)', function (): void {
    expect(adoptionColors('<p class="text-white">&#8211; #fff #abcdef rgb(0 0 0)</p>'))->toBe(['text-white', '#fff', '#abcdef', 'rgb('])
        ->and(adoptionColors('<a href="#top">&#38;</a>'))->toBe([]);
});

it('uses only defined class names in product views (R4)', function (): void {
    $design = adoptionDefinedClasses(ProjectFiles::in(['resources/css/ds'], ['css']));
    $pages = adoptionDefinedClasses([...ProjectFiles::in(['resources/css/entries'], ['css']), 'public/errors/errors.css']);

    foreach (adoptionViews() as $file) {
        if (in_array('R4', adoptionExempt($file), true)) {
            continue;
        }

        expect(adoptionClassViolations(adoptionSource($file), $design, $pages))->toBe([], "[R4] {$file}");
    }
});

it('detects undefined, internal and utility class names (rule self-check R4)', function (): void {
    $design = ['ui-card' => true];
    $pages = ['site-row' => true];

    expect(adoptionClassViolations('<p class="ui-card ui-ghost site-row site-ghost hit-area p-4 flex foo">', $design, $pages))->toHaveCount(6)
        ->and(adoptionClassViolations('<div @class([\'ui-card\', \'ui-bad\' => $x])>', $design, $pages))->toHaveCount(1)
        ->and(adoptionClassViolations('<p class="ui-card {{ $dynamic }}">', $design, $pages))->toBeEmpty();
});

it('keeps the Tailwind source scan closed so utility classes cannot leak into the design system (R4)', function (): void {
    $entry = ProjectFiles::read('resources/css/entries/ds.css');

    expect($entry)->toContain('source(none)')
        ->and(preg_match_all('/@source\s+inline\("([^"]*)"\)/', $entry, $inline))->toBe(1)
        ->and($inline[1][0])->toBe('chrome hit-area press');
});

it('allows no new !important beyond the budget (R8)', function (): void {
    $files = [...ProjectFiles::in(['resources/css', 'resources/js'], ['css']), 'public/errors/errors.css', 'resources/views/site/mail/theme.css'];

    foreach ($files as $file) {
        if (str_starts_with($file, 'resources/css/filament')) {
            continue;
        }

        $count = substr_count((string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read($file)), '!important');

        expect($count)->toBe(ADOPTION_IMPORTANT_BUDGET[$file] ?? 0, "[R8] !important sayısı bütçeyle eşleşmiyor: {$file} (bütçe ".(ADOPTION_IMPORTANT_BUDGET[$file] ?? 0).", bulunan {$count}). Yeni kullanım kasıtlıysa tabloya gerekçeyle ekleyin; azaldıysa bütçeyi küçültün.");
    }
});

it('keeps the !important budget table free of files that no longer exist (R8)', function (): void {
    foreach (array_keys(ADOPTION_IMPORTANT_BUDGET) as $file) {
        expect(is_file(base_path($file)))->toBeTrue("[R8] bütçe tablosunda olmayan dosya: {$file}");
    }
});

it('keeps component styles off the primitive colour layer and the duration literals out of component styles (R6)', function (): void {
    foreach (ProjectFiles::in(['resources/css/ds'], ['css']) as $file) {
        if (in_array(basename($file), ['tokens.css', 'contrast.css'], true)) {
            continue;
        }

        $css = (string) preg_replace('#/\*.*?\*/#s', '', ProjectFiles::read($file));

        expect(preg_match('/var\(--(?:neutral|red|green|amber|cyan)-\d+\)/', $css))->toBe(0, "[R6] bileşen CSS'i primitive katmanı okuyor (semantik token kullanın): {$file}");

        preg_match_all('/(?<![\w.#-])(\d*\.?\d+)(ms|s)\b/', $css, $durations, PREG_SET_ORDER);

        foreach ($durations as $duration) {
            expect((float) $duration[1] === 0.0 || in_array($duration[0], ['0.01ms', '1ms', '9999s'], true))->toBeTrue("[R6] sabit süre {$duration[0]} (--duration-* token'ı kullanın): {$file}");
        }
    }
});

it('lets design system scripts write only measured --ui-* variables and no raw style or colour (R7)', function (): void {
    foreach ([...ProjectFiles::in(['resources/js/ds', 'resources/js/entries', 'resources/js/boot'], ['js']), ...ProjectFiles::in(['public/errors', 'public/boot'], ['js'])] as $file) {
        expect(adoptionScriptViolations(adoptionScript($file)))->toBe([], "[R7] betik DS'yi aşıyor: {$file}");

        if (! in_array($file, ADOPTION_HTML_ASSIGNMENT, true)) {
            expect(preg_match('/\.(?:innerHTML|outerHTML)\s*=|insertAdjacentHTML\(/', adoptionScript($file)))->toBe(0, "[R7] HTML ataması izin tablosunda değil: {$file}");
        }
    }

    foreach (ADOPTION_HTML_ASSIGNMENT as $file) {
        expect(preg_match('/\.(?:innerHTML|outerHTML)\s*=/', adoptionScript($file)))->toBe(1, "Bayat izin (HTML ataması yok): {$file}");
    }
});

it('detects script violations (rule self-check R7)', function (): void {
    expect(adoptionScriptViolations("el.style.height = '1px'; el.style.setProperty('--x', 1); box.className = 'ui-card'; c = '#fff000';"))->toHaveCount(4)
        ->and(adoptionScriptViolations("el.style.setProperty('--ui-left', '1px'); el.style.removeProperty(name);"))->toBe([]);
});

it('writes only data attribute values the design system styles (R10)', function (): void {
    $vocabulary = adoptionDataVocabulary();

    expect($vocabulary)->toHaveKeys(['gap', 'tone', 'variant']);

    foreach (adoptionViews() as $file) {
        if (in_array('R10', adoptionExempt($file), true)) {
            continue;
        }

        expect(adoptionDataViolations(adoptionSource($file), $vocabulary))->toBe([], "[R10] tanınmayan data-* değeri: {$file}");
    }
});

it('detects an unknown data attribute value (rule self-check R10)', function (): void {
    $vocabulary = ['gap' => ['xs' => true, 'sm' => true]];

    expect(adoptionDataViolations('<ul data-gap="mdd" data-gap="xs" data-gap="{{ $g }}" data-other="x">', $vocabulary))->toHaveCount(1);
});

it('calls design system components with known attributes, existing names and contract values (R11)', function (): void {
    $manifest = ComponentManifest::discover();

    foreach ([...adoptionViews(), ...ProjectFiles::in(['resources/views/ds'], ['php']), ...ProjectFiles::in(['resources/views/components'], ['php'])] as $file) {
        expect(adoptionCallViolations((string) preg_replace('/\{\{--.*?--\}\}/s', '', ProjectFiles::read($file)), $manifest))->toBe([], "[R11] {$file}");
    }
});

it('detects an unknown component attribute or value (rule self-check R11)', function (): void {
    $manifest = ComponentManifest::discover();

    expect(adoptionCallViolations('<x-ui.button varient="outline" data-x="1" wire:click="go">A</x-ui.button>', $manifest))->toHaveCount(1)
        ->and(adoptionCallViolations('<x-ui.button variant="outlined">A</x-ui.button>', $manifest))->toHaveCount(1)
        ->and(adoptionCallViolations('<x-ui.buton>A</x-ui.buton>', $manifest))->toHaveCount(1)
        ->and(adoptionCallViolations('<x-ui.button :variant="$v" variant="outline" size="sm" href="{{ $u }}">A</x-ui.button>', $manifest))->toBe([]);
});

it('catches a mistyped component attribute while rendering (R11 runtime)', function (): void {
    expect(fn () => Blade::render('<x-ui.button varient="outline">A</x-ui.button>'))
        ->toThrow(ViewException::class, 'did you mean "variant"')
        ->and(Blade::render('<x-ui.button variant="outline" data-x="1" autofocus>A</x-ui.button>'))->toContain('data-variant="outline"');
});

it('suggests the contract property for a near miss and ignores real HTML attributes', function (): void {
    $guard = new ComponentAttributeGuard(ComponentManifest::discover());

    expect($guard->suggestion('varient', ['variant', 'size']))->toBe('variant')
        ->and($guard->suggestion('autocomplete', ['variant', 'size']))->toBeNull()
        ->and($guard->suggestion('data-varient', ['variant']))->toBeNull()
        ->and($guard->suggestion('loading-targe', ['loadingTarget']))->toBe('loadingTarget')
        ->and(ComponentAttributeGuard::componentName('components.ui.nav.index'))->toBe('x-ui.nav')
        ->and(ComponentAttributeGuard::componentName('components.ui.card.header'))->toBe('x-ui.card.header');
});

it('builds no DS markup in PHP outside the listed files (R12)', function (): void {
    $found = [];

    foreach (ProjectFiles::in(['app'], ['php']) as $file) {
        if (preg_match('/class=\\\\?["\']ui-|setAttribute\(\s*[\'"]class[\'"]\s*,\s*[\'"]ui-/', ProjectFiles::read($file)) === 1) {
            $found[] = $file;
        }
    }

    expect($found)->toEqualCanonicalizing(array_keys(ADOPTION_PHP_MARKUP), '[R12] PHP, DS işaretlemesi üretiyor: Blade bileşeni kullanın; zorunluysa ADOPTION_PHP_MARKUP tablosuna gerekçeyle yazın.');
});

it('keeps the exception table honest: every entry names a real file that still breaks the rule (no stale entries)', function (): void {
    $violates = [
        'R1' => fn (string $file): bool => adoptionRawTags(adoptionSource($file)) !== [],
        'R2' => fn (string $file): bool => adoptionInlineStyle(adoptionSource($file)),
        'R3' => fn (string $file): bool => adoptionColors(adoptionSource($file)) !== [],
        'R4' => fn (string $file): bool => adoptionClassViolations(
            adoptionSource($file),
            adoptionDefinedClasses(ProjectFiles::in(['resources/css/ds'], ['css'])),
            adoptionDefinedClasses([...ProjectFiles::in(['resources/css/entries'], ['css']), 'public/errors/errors.css']),
        ) !== [],
        'R10' => fn (string $file): bool => adoptionDataViolations(adoptionSource($file), adoptionDataVocabulary()) !== [],
    ];

    foreach (ADOPTION_EXCEPTIONS as $file => [$rules, $reason]) {
        expect(is_file(base_path($file)))->toBeTrue("Bayat istisna (dosya yok): {$file}")
            ->and(strlen($reason))->toBeGreaterThan(20, "İstisna gerekçesiz: {$file}");

        foreach ($rules as $rule) {
            expect($violates[$rule]($file))->toBeTrue("Bayat istisna {$rule}: {$file} artık ihlal etmiyor; tablodan silin.");
        }
    }

    foreach (ADOPTION_PHP_MARKUP as $file => $reason) {
        expect(is_file(base_path($file)))->toBeTrue("Bayat PHP izni: {$file}")
            ->and(strlen($reason))->toBeGreaterThan(20);
    }
});

it('covers every view directory that is not panel or design system: new directories are scanned automatically', function (): void {
    $scanned = collect(adoptionViews())->map(fn (string $file): string => explode('/', $file)[2])->unique()->values()->all();

    expect($scanned)->toContain('accounts', 'auth', 'billing', 'comms', 'errors', 'livewire', 'pwa', 'seo', 'site', 'status', 'support')
        ->and(adoptionViews())->not->toContain('resources/views/auth/profile-sessions.blade.php')
        ->and(adoptionViews())->not->toContain('resources/views/components/ui/button.blade.php');
});
