<?php

namespace App\Support\DesignSystem;

use App\Support\Pwa\Color;
use LogicException;

/**
 * Tasarım sistemi token'larının tek okuyucusu: değerler `resources/css/ds/tokens.css` (primitive `:root` ve semantik `@theme`)
 * içinden okunur. `var()` takma adları, tek birimli `calc()` çarpım/bölümü ve sRGB `color-mix()` sunucuda çözülür; böylece
 * PHP tarafı (stil rehberi, çizimler, e-posta rengi, site tema rengi) tarayıcının hesapladığı değeri görür.
 *
 * Stil rehberi sayfaları değerleri elle yazmaz; böylece rehber ile gerçek CSS hiçbir zaman ayrışmaz.
 */
final class TokenCatalog
{
    /** Bir rem'in piksel karşılığı (kök yazı boyutu tarayıcı varsayılanı 16px kabul edilir; yalnız gösterim içindir). */
    private const PIXELS_PER_REM = 16;

    /**
     * Başvuru tablosu grupları (sıralı): grup anahtarı => token adı deseni. İlk eşleşen grup kazanır; eşleşmeyen token `other` olur.
     * Her token tam bir gruba düşer, bu yüzden stil rehberi tokens.css'in TAMAMINI gösterir.
     */
    private const REFERENCE_GROUPS = [
        'palette' => '/^(?:neutral|red|green|amber|cyan)-\d+$|^shadow-color$|^radius$/',
        'color' => '/^(?:color|state)-/',
        'typography' => '/^(?:font|text|tracking)-/',
        'radius' => '/^radius-/',
        'shadow' => '/^shadow-/',
        'motion' => '/^(?:ease|duration|animate)-|^(?:press|busy|disabled|quiet)-opacity$|^busy-delay$/',
        'layering' => '/^z-/',
        'spacing' => '/^spacing$|^(?:control|icon|check|switch|badge|chip|avatar|marker|brand-mark|prose|border|emphasis|halo|ring|underline|hit)-/',
        'layout' => '/^(?:container|breakpoint|col-min|panel|menu|popover|label|gutter|header|tabbar|section-pad|viewport|safe)-|^gutter$|-max-h$|^hover-card-w$/',
    ];

    /** @var array<string, string>|null Ön eksiz değişken adı (`color-primary`) => ham (yazıldığı gibi) değer. */
    private ?array $tokens = null;

    /** @var list<string>|null Primitive katmandaki (`:root`, `@theme` öncesi) token adları. */
    private ?array $primitives = null;

    /** @var array<string, string> Çözülmüş değer önbelleği. */
    private array $resolved = [];

    public function __construct(private readonly ?string $path = null) {}

    /**
     * Verilen önekle başlayan token'lar; dönen anahtarlardan önek ve ayraç çıkarılır (`color` + `color-primary` => `primary`).
     *
     * @return array<string, string>
     */
    public function group(string $prefix): array
    {
        $group = [];

        foreach (array_keys($this->all()) as $name) {
            if (str_starts_with($name, $prefix.'-')) {
                $group[substr($name, strlen($prefix) + 1)] = $this->resolve($name, []);
            }
        }

        return $group;
    }

    /**
     * Başvuru tablosu: token adları gruplara bölünmüş (her token tam bir kez), dosya sırasıyla.
     *
     * @return array<string, list<string>> grup anahtarı => ön eksiz token adları
     */
    public function reference(): array
    {
        $groups = array_fill_keys([...array_keys(self::REFERENCE_GROUPS), 'other'], []);

        foreach (array_keys($this->all()) as $name) {
            $group = 'other';

            foreach (self::REFERENCE_GROUPS as $key => $pattern) {
                if (preg_match($pattern, $name) === 1) {
                    $group = $key;

                    break;
                }
            }

            $groups[$group][] = $name;
        }

        return array_filter($groups);
    }

    /** Token primitive katmanda (ham değer) mı; değilse semantik katmandadır. */
    public function isPrimitive(string $name): bool
    {
        $this->all();

        return in_array($name, $this->primitives ?? [], true);
    }

    /**
     * Tek bir token'ın çözülmüş değeri; yoksa null.
     *
     * @throws LogicException Takma adlar birbirine dönüyorsa
     */
    public function value(string $name): ?string
    {
        return isset($this->all()[$name]) ? $this->resolve($name, []) : null;
    }

    /** Tek bir token'ın dosyada yazıldığı hali (takma ad çözülmeden); yoksa null. */
    public function raw(string $name): ?string
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * Token'ın "#rrggbb" rengi.
     *
     * @throws LogicException Token yoksa ya da opak onaltılık renge çözülmüyorsa
     */
    public function color(string $name): string
    {
        return Color::normalize($this->value($name))
            ?? throw new LogicException("Token opak bir renk değil: --{$name}");
    }

    /**
     * Yazı ölçeği basamakları: boyut, satır yüksekliği ve (varsa) harf aralığı.
     *
     * @return array<string, array{size: string, line: string, tracking: string|null}>
     */
    public function typeScale(): array
    {
        $scale = [];

        foreach ($this->group('text') as $name => $value) {
            if (str_contains($name, '--')) {
                continue;
            }

            $scale[$name] = [
                'size' => self::pixels($value),
                'line' => self::pixels($this->value("text-{$name}--line-height")),
                'tracking' => $this->value("text-{$name}--letter-spacing"),
            ];
        }

        return $scale;
    }

    /** `0.875rem` => `14px`; rem olmayan değer olduğu gibi döner. */
    public static function pixels(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        if (preg_match('/^(-?\d*\.?\d+)rem$/', trim($value), $match) !== 1) {
            return trim($value);
        }

        return self::trimNumber((float) $match[1] * self::PIXELS_PER_REM, 2).'px';
    }

    /**
     * @param  list<string>  $path  Çözülmekte olan takma ad zinciri (döngü denetimi)
     */
    private function resolve(string $name, array $path): string
    {
        if (isset($this->resolved[$name])) {
            return $this->resolved[$name];
        }

        if (in_array($name, $path, true)) {
            throw new LogicException('Token takma adlarında döngü: --'.implode(' -> --', [...$path, $name]));
        }

        $path[] = $name;

        $value = (string) preg_replace_callback(
            '/var\(\s*--([a-z0-9-]+)\s*(?:,([^()]*))?\)/',
            fn (array $match): string => isset($this->all()[$match[1]])
                ? $this->resolve($match[1], $path)
                : (isset($match[2]) ? trim($match[2]) : $match[0]),
            $this->all()[$name],
        );

        return $this->resolved[$name] = self::mixColors(self::calculate($value));
    }

    /** `calc(A * N)`, `calc(N * A)` ve `calc(A / N)` (tek birimli) ifadelerini hesaplar; diğerleri olduğu gibi kalır. */
    private static function calculate(string $value): string
    {
        $number = '(-?\d*\.?\d+)';
        $unit = '(rem|px|em|ms|s|%)?';

        return (string) preg_replace_callback(
            "/calc\(\s*{$number}{$unit}\s*([*\/])\s*{$number}{$unit}\s*\)/",
            function (array $match): string {
                [, $left, $leftUnit, $operator, $right] = $match;
                $rightUnit = $match[5] ?? '';

                if (($leftUnit !== '' && $rightUnit !== '') || ($operator === '/' && ($rightUnit !== '' || (float) $right === 0.0))) {
                    return $match[0];
                }

                $result = $operator === '*' ? (float) $left * (float) $right : (float) $left / (float) $right;

                return self::trimNumber($result, 5).($leftUnit !== '' ? $leftUnit : $rightUnit);
            },
            $value,
        );
    }

    /** `color-mix(in srgb, A [p%], B [p%])` ifadesini onaltılık ya da `rgb(r g b / a)` rengine çevirir. */
    private static function mixColors(string $value): string
    {
        $color = '(#[0-9a-fA-F]{3,6}|transparent)';
        $share = '(?:\s+(\d*\.?\d+)%)?';

        return (string) preg_replace_callback(
            "/color-mix\(\s*in srgb\s*,\s*{$color}{$share}\s*,\s*{$color}{$share}\s*\)/",
            function (array $match): string {
                [, $first] = $match;
                $firstShare = $match[2] !== '' ? (float) $match[2] / 100 : null;
                $second = $match[3];
                $secondShare = ($match[4] ?? '') !== '' ? (float) $match[4] / 100 : null;
                $weight = $secondShare ?? ($firstShare === null ? 0.5 : 1 - $firstShare);

                if ($second === 'transparent') {
                    return $first === 'transparent' ? 'transparent' : self::translucent($first, 1 - $weight);
                }

                return $first === 'transparent' ? self::translucent($second, $weight) : Color::mix($first, $second, $weight);
            },
            $value,
        );
    }

    /** `#rrggbb` + saydamlık => `rgb(r g b / a)`. */
    private static function translucent(string $hex, float $alpha): string
    {
        return 'rgb('.implode(' ', Color::rgb($hex)).' / '.self::trimNumber($alpha, 3).')';
    }

    /** 14.00 => "14", 0.18750 => "0.1875" */
    private static function trimNumber(float $number, int $precision): string
    {
        $text = number_format($number, $precision, '.', '');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    /** @return array<string, string> */
    private function all(): array
    {
        if ($this->tokens !== null) {
            return $this->tokens;
        }

        $source = (string) file_get_contents($this->path ?? resource_path('css/ds/tokens.css'));
        $source = (string) preg_replace('#/\*.*?\*/#s', '', $source);

        // Semantik katman `@theme` ile başlar; ondan önceki bildirimler primitive katmandır.
        $themeOffset = strpos($source, '@theme') ?: PHP_INT_MAX;

        preg_match_all('/^\s*--([a-z0-9-]+):\s*([^;]+);/m', $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $this->tokens = [];
        $this->primitives = [];

        foreach ($matches as $match) {
            $name = $match[1][0];
            $value = trim($match[2][0]);

            // `initial` Tailwind varsayılanını silen satırdır (örn. kırılım kaldırma); gerçek bir değer değildir.
            if ($value === 'initial') {
                continue;
            }

            if (isset($this->tokens[$name])) {
                throw new LogicException("Token iki kez bildirilmiş: --{$name}");
            }

            $this->tokens[$name] = $value;

            if ($match[0][1] < $themeOffset) {
                $this->primitives[] = $name;
            }
        }

        return $this->tokens;
    }
}
