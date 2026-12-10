<?php

namespace App\Support\DesignSystem\Tokens;

use App\Support\DesignSystem\TokenCatalog;
use App\Support\Pwa\Color;
use LogicException;

/**
 * `tokens.css` içeriğini Design Tokens Community Group biçimine (2025.10) çevirir. CSS kaynak olarak kalır; çıktı tasarım
 * araçlarıyla paylaşım içindir.
 *
 * Grup adı token adının ilk parçasıdır (`--color-primary` => `color.primary`). Yalnız başka bir token'ı okuyan değer takma ad
 * (`{neutral.1000}`) olur; hesaplanan değer çözülür ve CSS ifadesi `$extensions` altında saklanır. Biçimin karşılığı olmayan
 * değerler (animasyon kısaltması, görüntü alanına bağlı hesap) kök `$extensions` listesinde ham hâliyle durur; böylece her token
 * dosyada tam bir kez bulunur.
 *
 * Açıklama yalnız token'a ait yorumdur (aynı satırdaki yorum ya da onu boş satırsız izleyen blok yorum); `----` ile başlayan
 * bölüm başlık yorumları açıklama olmaz, kök `sections` listesinde token adlarını toplar. `contrast.css` içindeki
 * `prefers-contrast: more` ezmeleri `modes` altında, yazı ölçeği bileşik `typography` token'ı olarak, boşluk ölçeği türetilmiş
 * `spacing.scale-*` token'ları olarak yazılır (bu ikisi CSS'te karşılığı olmayan türetilmiş üyelerdir, `derivedFrom` taşır).
 */
final class DtcgExporter
{
    /** Biçimin bu araca özgü alanlarının ad alanı. */
    public const EXTENSION = 'app.design';

    private const SCHEMA = 'https://www.designtokens.org/schemas/2025.10/format.json';

    /** Boşluk ölçeği çarpanları (1 birim = `--spacing`): bileşen yerel ölçüleri bu çarpanların katlarıdır. */
    private const SPACING_STEPS = [0.5, 1, 1.5, 2, 3, 4, 5, 6, 8, 10, 12, 16, 20, 24];

    /** Yazı ölçeği bileşik token'ında kullanılan ağırlık. */
    private const TYPOGRAPHY_WEIGHT = 'font.weight-normal';

    private readonly string $path;

    public function __construct(?string $path = null)
    {
        $this->path = $path ?? resource_path('css/ds/tokens.css');
    }

    /** @return array<string, mixed> DTCG belgesi */
    public function export(): array
    {
        $catalog = new TokenCatalog($this->path);
        $declarations = $this->declarations();
        $paths = $this->paths(array_keys($declarations));
        $groups = [];
        $cssOnly = [];
        $values = [];
        $sections = [];

        foreach ($declarations as $name => $declaration) {
            $values[$name] = $this->typed($name, (string) $catalog->value($name));
        }

        foreach ($declarations as $name => $declaration) {
            if ($values[$name] === null) {
                $cssOnly['--'.$name] = $declaration['raw'];

                continue;
            }

            [$type, $value, $extension] = $values[$name];
            $token = ['$type' => $type, '$value' => $value];

            if (preg_match('/^var\(\s*--([a-z0-9-]+)\s*\)$/', $declaration['raw'], $alias) === 1 && ($values[$alias[1]] ?? null) !== null) {
                $token['$value'] = '{'.implode('.', $paths[$alias[1]]).'}';
            } elseif (preg_match('/(var|calc|color-mix|env)\(/', $declaration['raw']) === 1) {
                $extension['value'] = $declaration['raw'];
            }

            if ($declaration['description'] !== null) {
                $token['$description'] = $declaration['description'];
            }

            if ($declaration['deprecated'] !== null) {
                $token['$deprecated'] = $declaration['deprecated'];
            }

            $token['$extensions'] = [self::EXTENSION => ['name' => '--'.$name, ...$extension]];

            if ($declaration['section'] !== null) {
                $sections[$declaration['section']][] = '--'.$name;
            }

            [$group, $key] = $paths[$name];
            $groups[$group][$key] = $token;
        }

        $groups['typography'] = $this->typography($catalog, $paths);
        $groups['spacing'] = [...($groups['spacing'] ?? []), ...$this->spacingScale()];

        return [
            '$schema' => self::SCHEMA,
            ...$groups,
            '$extensions' => [self::EXTENSION => [
                'cssOnly' => $cssOnly,
                'modes' => ['contrast-more' => $this->contrastMode($paths)],
                'sections' => array_map(fn (string $title, array $names): array => ['title' => $title, 'tokens' => $names], array_keys($sections), $sections),
            ]],
        ];
    }

    /** Dosyaya yazılacak JSON metni. */
    public function json(): string
    {
        return json_encode($this->export(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * Bildirimler dosya sırasıyla. Açıklama aynı satırdaki yorumdur, yoksa bildirimi boş satırsız izleyen blok yorumdur; yorumdaki
     * `@deprecated <gerekçe>` token'ı kullanımdan kalkacak olarak işaretler. `----` ile başlayan yorum bölüm başlığıdır.
     *
     * @return array<string, array{raw: string, description: string|null, deprecated: string|null, section: string|null}>
     */
    private function declarations(): array
    {
        $source = (string) file_get_contents($this->path);
        preg_match_all('#/\*(.*?)\*/|^[ \t]*--([a-z0-9-]+):\s*([^;]+);(?:[ \t]*/\*(.*?)\*/)?|[{}]#ms', $source, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL | PREG_OFFSET_CAPTURE);

        $declarations = [];
        $comment = null;
        $section = null;
        $cursor = 0;

        foreach ($matches as $match) {
            [$text, $offset] = $match[0];
            $gap = substr($source, $cursor, $offset - $cursor);
            $cursor = $offset + strlen($text);

            // Boş satır yorumu sonraki bildirimlerden ayırır.
            if (preg_match('/\n[ \t]*\n/', $gap) === 1) {
                $comment = null;
            }

            if ($text === '{' || $text === '}') {
                $comment = null;

                continue;
            }

            if ($match[2][0] === null) {
                $block = (string) $match[1][0];

                if (str_starts_with(trim($block), '----')) {
                    $section = $this->sentence($block);
                    $comment = null;
                } else {
                    $comment = $block;
                }

                continue;
            }

            $raw = trim((string) $match[3][0]);

            if ($raw === 'initial') {
                continue;
            }

            $note = $match[4][0] ?? $comment;
            $deprecated = null;

            if ($note !== null && preg_match('/@deprecated\s+(.*)/s', $note, $found) === 1) {
                $deprecated = $this->sentence($found[1]);
                $note = substr($note, 0, (int) strpos($note, '@deprecated'));
            }

            $declarations[(string) $match[2][0]] = [
                'raw' => $raw,
                'description' => $this->sentence($note),
                'deprecated' => $deprecated,
                'section' => $section,
            ];
        }

        return $declarations;
    }

    /**
     * Yazı ölçeği bileşik token'ları (`typography.xs` ...): aile, boyut ve ağırlık takma ad; satır yüksekliği boyuta oranı (sayı);
     * harf aralığı `em` yerine piksel boyuttur (biçimde `em` ölçü birimi değildir).
     *
     * @param  array<string, array{0: string, 1: string}>  $paths
     * @return array<string, array<string, mixed>>
     */
    private function typography(TokenCatalog $catalog, array $paths): array
    {
        $tokens = [];

        foreach ($catalog->typeScale() as $step => $metrics) {
            $size = (float) $metrics['size'];
            $tracking = $catalog->value("text-{$step}--letter-spacing");
            $trackingPixels = $tracking === null ? 0 : round((float) $tracking * $size, 4);

            $tokens[$step] = [
                '$type' => 'typography',
                '$value' => [
                    'fontFamily' => '{font.sans}',
                    'fontSize' => '{'.implode('.', $paths['text-'.$step]).'}',
                    'fontWeight' => '{'.self::TYPOGRAPHY_WEIGHT.'}',
                    'letterSpacing' => $this->measure((string) $trackingPixels, 'px'),
                    'lineHeight' => round((float) $metrics['line'] / $size, 4),
                ],
                '$extensions' => [self::EXTENSION => ['derivedFrom' => ['--text-'.$step, '--text-'.$step.'--line-height']]],
            ];
        }

        return $tokens;
    }

    /**
     * Boşluk ölçeği: `--spacing` tabanının katları (`spacing.scale-1` = 0.25rem).
     *
     * @return array<string, array<string, mixed>>
     */
    private function spacingScale(): array
    {
        $base = (float) (new TokenCatalog($this->path))->value('spacing');
        $scale = [];

        foreach (self::SPACING_STEPS as $step) {
            $scale['scale-'.str_replace('.', '-', (string) $step)] = [
                '$type' => 'dimension',
                '$value' => $this->measure((string) round($base * $step, 4), 'rem'),
                '$extensions' => [self::EXTENSION => ['derivedFrom' => '--spacing', 'multiplier' => $step]],
            ];
        }

        return $scale;
    }

    /**
     * `prefers-contrast: more` ezmeleri: token yolu => takma ad (`{neutral.500}`) ya da CSS ifadesi.
     *
     * @param  array<string, array{0: string, 1: string}>  $paths
     * @return array<string, string>
     */
    private function contrastMode(array $paths): array
    {
        $file = dirname($this->path).'/components/contrast.css';
        $css = is_file($file) ? (string) file_get_contents($file) : '';

        if (preg_match('/@media \(prefers-contrast: more\)\s*\{\s*:root\s*\{(.*?)\}/s', $css, $block) !== 1) {
            return [];
        }

        preg_match_all('/--([a-z0-9-]+):\s*([^;]+);/', $block[1], $overrides, PREG_SET_ORDER);

        $mode = [];

        foreach ($overrides as [, $name, $value]) {
            $path = isset($paths[$name]) ? implode('.', $paths[$name]) : $name;
            $value = trim($value);
            $mode[$path] = preg_match('/^var\(\s*--([a-z0-9-]+)\s*\)$/', $value, $alias) === 1 && isset($paths[$alias[1]])
                ? '{'.implode('.', $paths[$alias[1]]).'}'
                : $value;
        }

        return $mode;
    }

    private function sentence(?string $comment): ?string
    {
        $text = trim((string) preg_replace(['/^\s*\|\s?/m', '/-{3,}/', '/\s+/'], ['', '', ' '], (string) $comment));

        return $text === '' ? null : $text;
    }

    /**
     * @param  list<string>  $names
     * @return array<string, array{0: string, 1: string}> token adı => [grup, anahtar]
     */
    private function paths(array $names): array
    {
        $prefixes = [];

        foreach ($names as $name) {
            if (str_contains($name, '-')) {
                $prefixes[strstr($name, '-', true)] = true;
            }
        }

        $paths = [];
        $taken = [];

        foreach ($names as $name) {
            if (str_contains($name, '-')) {
                [$group, $key] = explode('-', $name, 2);
            } else {
                // Hem token hem grup olan ad (`--radius`) grubun `base` üyesidir; tek başına duran ad `base` grubuna girer.
                [$group, $key] = isset($prefixes[$name]) ? [$name, 'base'] : ['base', $name];
            }

            if (isset($taken[$group.'.'.$key])) {
                throw new LogicException("İki token aynı yola düşüyor: {$group}.{$key}");
            }

            $taken[$group.'.'.$key] = true;
            $paths[$name] = [$group, $key];
        }

        return $paths;
    }

    /** @return array{0: string, 1: mixed, 2: array<string, string>}|null [tür, değer, ek bilgi]; biçimde karşılığı yoksa null */
    private function typed(string $name, string $value): ?array
    {
        $value = trim($value);

        if (preg_match('/^env\([^,]+,\s*([^()]+)\)$/', $value, $env) === 1) {
            return $this->typed($name, $env[1]);
        }

        if (($color = $this->color($value, $name)) !== null) {
            return ['color', $color, []];
        }

        if (str_starts_with($name, 'font-weight-') && ctype_digit($value)) {
            return ['fontWeight', (int) $value, []];
        }

        if (preg_match('/^(-?\d*\.?\d+)(rem|px)$/', $value, $match) === 1) {
            return ['dimension', $this->measure($match[1], $match[2]), []];
        }

        if (preg_match('/^(\d*\.?\d+)(ms|s)$/', $value, $match) === 1) {
            return ['duration', $this->measure($match[1], $match[2]), []];
        }

        if (preg_match('/^-?\d*\.?\d+$/', $value) === 1) {
            return ['number', $this->number($value), []];
        }

        // Yüzde ve harf aralığı (`em`) biçimde ölçü türü değildir: oran olarak sayı yazılır, birim ek bilgide kalır.
        if (preg_match('/^(-?\d*\.?\d+)(%|em)$/', $value, $match) === 1) {
            return ['number', $match[2] === '%' ? round((float) $match[1] / 100, 6) : $this->number($match[1]), ['unit' => $match[2]]];
        }

        if (preg_match('/^cubic-bezier\(([^()]+)\)$/', $value, $match) === 1) {
            return ['cubicBezier', array_map(fn (string $part): int|float => $this->number(trim($part)), explode(',', $match[1])), []];
        }

        if (preg_match('/^font-(sans|mono)$/', $name) === 1) {
            return ['fontFamily', array_map(fn (string $family): string => trim($family, " \"'"), explode(',', $value)), []];
        }

        if (str_starts_with($name, 'shadow-') && ($shadow = $this->shadow($value)) !== null) {
            return ['shadow', $shadow, []];
        }

        return null;
    }

    /** @return array{colorSpace: string, components: list<float|int>, alpha: float|int, hex: string}|null */
    private function color(string $value, string $name): ?array
    {
        $alpha = 1;

        if ($value === 'transparent') {
            $rgb = [0, 0, 0];
            $alpha = 0;
        } elseif (preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', $value) === 1) {
            $rgb = Color::rgb((string) Color::normalize($value));
        } elseif (preg_match('/^rgb\((\d+) (\d+) (\d+)(?: \/ (\d*\.?\d+))?\)$/', $value, $match) === 1) {
            $rgb = [(int) $match[1], (int) $match[2], (int) $match[3]];
            $alpha = isset($match[4]) ? $this->number($match[4]) : 1;
        } elseif ($name === 'shadow-color' && preg_match('/^(\d+) (\d+) (\d+)$/', $value, $match) === 1) {
            $rgb = [(int) $match[1], (int) $match[2], (int) $match[3]];
        } else {
            return null;
        }

        return [
            'colorSpace' => 'srgb',
            'components' => array_map(fn (int $channel): float|int => $this->number((string) round($channel / 255, 6)), $rgb),
            'alpha' => $alpha,
            'hex' => sprintf('#%02x%02x%02x', ...$rgb),
        ];
    }

    /** @return list<array<string, mixed>>|null */
    private function shadow(string $value): ?array
    {
        $length = '(-?\d*\.?\d+(?:px|rem)?)';
        $layers = [];

        foreach (preg_split('/,\s*(?![^()]*\))/', $value) ?: [] as $layer) {
            if (preg_match("/^{$length} {$length} {$length} {$length} (rgb\([^()]+\))$/", trim($layer), $match) !== 1) {
                return null;
            }

            $sizes = array_map(function (string $size): array {
                if (preg_match('/^(-?\d*\.?\d+)(px|rem)?$/', $size, $parts) !== 1) {
                    throw new LogicException("Geçersiz gölge ölçüsü: {$size}");
                }

                return $this->measure($parts[1], $parts[2] ?? 'px');
            }, array_slice($match, 1, 4));

            $layers[] = ['color' => $this->color($match[5], ''), 'offsetX' => $sizes[0], 'offsetY' => $sizes[1], 'blur' => $sizes[2], 'spread' => $sizes[3]];
        }

        return $layers === [] ? null : $layers;
    }

    /** @return array{value: float|int, unit: string} */
    private function measure(string $number, string $unit): array
    {
        return ['value' => $this->number($number), 'unit' => $unit];
    }

    private function number(string $text): int|float
    {
        $number = (float) $text;

        return floor($number) === $number ? (int) $number : $number;
    }
}
