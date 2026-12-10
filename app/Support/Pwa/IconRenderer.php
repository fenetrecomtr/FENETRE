<?php

namespace App\Support\Pwa;

use App\Models\PwaAsset;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use GdImage;
use RuntimeException;
use Transliterator;

/**
 * GD ile marka ikonlarını üretir. Kaynak sırası: yüklenen logo (PNG/WebP/JPG), yoksa harf monogramı.
 * Çıktılar PNG baytlarıdır; favicon.ico birden çok boyutu içeren bir ICO'dur.
 */
final class IconRenderer
{
    /** Gömülü yazı tipinin (Latin alt kümesi) desteklediği en yüksek kod noktası ve ek harfler. */
    private const FONT_MAX_CODEPOINT = 0xFF;

    private const FONT_EXTRA_CODEPOINTS = [0x131, 0x152, 0x153];

    /**
     * Gömülü yazı tipinde bulunmayan Türkçe büyük harfler: taban harf + işaret (üst nokta, breve, çengel)
     * olarak çizilir. Değer: taban harf ve işaret türü.
     */
    private const COMPOSED_GLYPHS = [
        'İ' => ['I', 'dot'],
        'Ğ' => ['G', 'breve'],
        'Ş' => ['S', 'cedilla'],
    ];

    /** @var array<string, GdImage|null> Koleksiyon => çözülmüş kaynak görsel; her tuval için diskten yeniden açılmaz (yalnızca okunur). */
    private array $sources = [];

    public function __construct(
        private readonly PwaSettings $settings,
        private readonly GeneralSettings $general,
    ) {}

    /** İsimle ikon üretir (PNG ya da ICO baytları). */
    public function render(string $name): string
    {
        if ($name === IconSet::FAVICON_ICO) {
            return $this->ico();
        }

        ['size' => $size, 'kind' => $kind] = IconSet::definition($name);

        return $this->png($this->canvas($size, $kind));
    }

    /** iOS açılış görseli: arka plan rengi ve ortada ikon. */
    public function splash(int $width, int $height): string
    {
        $image = $this->blank($width, $height);
        $this->fill($image, Color::rgb($this->settings->background_color), $width, $height);

        $iconSize = (int) round(min($width, $height) * 0.28);
        $icon = $this->canvas($iconSize, 'any');
        imagecopy($image, $icon, intdiv($width - $iconSize, 2), intdiv($height - $iconSize, 2), 0, 0, $iconSize, $iconSize);

        return $this->png($image);
    }

    /** Birden çok boyutlu ICO: ICONDIR + PNG girdileri (GD ICO yazmaz, baytlar elle dizilir). */
    private function ico(): string
    {
        $entries = [];

        foreach (config('pwa.ico_sizes') as $size) {
            $entries[] = ['size' => $size, 'data' => $this->png($this->canvas($size, 'favicon'))];
        }

        $header = pack('vvv', 0, 1, count($entries));
        $directory = '';
        $body = '';
        $offset = 6 + 16 * count($entries);

        foreach ($entries as $entry) {
            $length = strlen($entry['data']);
            $dimension = $entry['size'] >= 256 ? 0 : $entry['size'];
            $directory .= pack('CCCCvvVV', $dimension, $dimension, 0, 0, 1, 32, $length, $offset);
            $body .= $entry['data'];
            $offset += $length;
        }

        return $header.$directory.$body;
    }

    /** Verilen türde kare bir ikon tuvali çizer. */
    private function canvas(int $size, string $kind): GdImage
    {
        $background = Color::rgb($this->settings->icon_background_color ?: $this->settings->theme_color);
        $image = $this->blank($size, $size);

        $maskableSource = $kind === 'maskable' ? $this->loadSource(PwaAsset::COLLECTION_ICON_MASKABLE) : null;

        if ($maskableSource !== null) {
            // Güvenli bölgesi hazır logo: tuvali doldurur.
            imagecopyresampled($image, $maskableSource, 0, 0, 0, 0, $size, $size, imagesx($maskableSource), imagesy($maskableSource));

            return $image;
        }

        $solid = in_array($kind, ['maskable', 'apple'], true);
        $ratio = match ($kind) {
            'maskable' => (float) config('pwa.maskable_content_ratio'),
            'apple' => 0.72,
            'favicon' => 0.94,
            default => (float) config('pwa.any_content_ratio'),
        };

        $source = $this->loadSource(PwaAsset::COLLECTION_ICON);

        if ($solid) {
            $this->fill($image, $background, $size, $size);
        } elseif ($source === null) {
            // Monogram "any" ikonu: yuvarlatılmış kare zemin; şeffaf köşeler.
            $this->roundedRect($image, $background, $size, (int) round($size * 0.22));
        }

        if ($source !== null) {
            $this->placeLogo($image, $source, $size, $ratio);
        } else {
            $this->drawMonogram($image, $size, $background, $kind === 'any' || $kind === 'favicon' ? 0.62 : $ratio * 0.9);
        }

        return $image;
    }

    /** Logoyu oranını koruyarak ortalar. */
    private function placeLogo(GdImage $image, GdImage $logo, int $size, float $ratio): void
    {
        $box = (int) round($size * $ratio);
        $scale = min($box / imagesx($logo), $box / imagesy($logo));
        $width = max(1, (int) round(imagesx($logo) * $scale));
        $height = max(1, (int) round(imagesy($logo) * $scale));

        imagecopyresampled($image, $logo, intdiv($size - $width, 2), intdiv($size - $height, 2), 0, 0, $width, $height, imagesx($logo), imagesy($logo));
    }

    /**
     * Monogram harflerini zemin parlaklığına göre okunur renkte, kutuya sığacak büyüklükte ortalar.
     *
     * @param  list<int>  $background
     */
    private function drawMonogram(GdImage $image, int $size, array $background, float $ratio): void
    {
        $text = $this->monogram();
        $font = resource_path((string) config('pwa.font'));
        $color = Color::luminance($background) > 0.179 ? [0, 0, 0] : [255, 255, 255];
        // İki harf tuvalin daha küçük bir bölümünü kaplar (tek harf: tam oran).
        $box = $size * (mb_strlen($text) > 1 ? min($ratio, 0.46) : $ratio);

        // Ölçü ve çizim taban harflerle yapılır; bileşik harflerin işaretleri ayrıca çizilir.
        $base = strtr($text, array_map(fn (array $glyph): string => $glyph[0], self::COMPOSED_GLYPHS));

        $reference = $this->textBounds($font, 100, $base);
        $width = $reference[2] - $reference[0];
        $height = $reference[1] - $reference[7];
        $fontSize = 100 * min($box / max(1, $width), $box / max(1, $height));

        $bounds = $this->textBounds($font, $fontSize, $base);
        $x = (int) round(($size - ($bounds[2] - $bounds[0])) / 2 - $bounds[0]);
        $y = (int) round(($size - ($bounds[1] - $bounds[7])) / 2 - $bounds[7]);

        imagealphablending($image, true);
        $ink = $this->allocate($image, $color);
        imagettftext($image, $fontSize, 0, $x, $y, $ink, $font, $base);

        $this->drawMarks($image, $text, $base, $font, $fontSize, $x, $y, $ink);
    }

    /** Bileşik harflerin işaretlerini (İ noktası, Ğ breve, Ş çengel) taban harfin üstüne/altına çizer. */
    private function drawMarks(GdImage $image, string $text, string $base, string $font, float $fontSize, int $x, int $y, int $ink): void
    {
        $capHeight = $this->capHeight($font, $fontSize);
        $stroke = max(1.0, $fontSize * 0.16);
        $letters = mb_str_split($base);

        foreach (mb_str_split($text) as $index => $character) {
            $mark = self::COMPOSED_GLYPHS[$character][1] ?? null;

            if ($mark === null) {
                continue;
            }

            $before = $index === 0 ? 0 : $this->textBounds($font, $fontSize, implode('', array_slice($letters, 0, $index)))[2];
            $through = $this->textBounds($font, $fontSize, implode('', array_slice($letters, 0, $index + 1)))[2];
            $centerX = (int) round($x + ($before + $through) / 2);

            match ($mark) {
                'dot' => imagefilledellipse($image, $centerX, (int) round($y - $capHeight - $stroke * 1.1), (int) round($stroke * 1.3), (int) round($stroke * 1.3), $ink),
                'breve' => $this->strokeArc($image, $centerX, (int) round($y - $capHeight - $stroke * 1.9), (int) round($stroke * 3.2), (int) round($stroke * 1.6), (int) round($stroke * 0.8), $ink),
                'cedilla' => $this->strokeArc($image, $centerX - (int) round($stroke * 0.3), (int) round($y - $stroke * 0.3), (int) round($stroke * 2.0), (int) round($stroke * 1.5), (int) round($stroke * 0.7), $ink),
            };
        }
    }

    /** Alt yarım halka (kâse biçimi) çizer: breve ve çengel işaretleri için; dolu çokgen olduğundan kenarlar düzgündür. */
    private function strokeArc(GdImage $image, int $centerX, int $centerY, int $width, int $height, int $thickness, int $ink): void
    {
        $outer = [];
        $inner = [];

        for ($degrees = 0; $degrees <= 180; $degrees += 10) {
            $cos = cos(deg2rad($degrees));
            $sin = sin(deg2rad($degrees));
            $outer[] = [$centerX + $width / 2 * $cos, $centerY + $height * $sin];
            $inner[] = [$centerX + ($width / 2 - $thickness) * $cos, $centerY + ($height - $thickness) * $sin];
        }

        $points = [];

        foreach ([...$outer, ...array_reverse($inner)] as [$pointX, $pointY]) {
            $points[] = (int) round($pointX);
            $points[] = (int) round($pointY);
        }

        imagefilledpolygon($image, $points, $ink);
    }

    /** Büyük harf yüksekliği (taban çizgisinden üste, piksel). */
    private function capHeight(string $font, float $fontSize): float
    {
        $bounds = $this->textBounds($font, $fontSize, 'I');

        return (float) ($bounds[1] - $bounds[7]);
    }

    /**
     * Metnin sınır kutusu (GD `imagettfbbox` düzeni: 0-1 sol alt, 2-3 sağ alt, 4-5 sağ üst, 6-7 sol üst); yazı tipi okunamazsa istisna.
     *
     * @return array<int, int>
     */
    private function textBounds(string $font, float $fontSize, string $text): array
    {
        $bounds = imagettfbbox($fontSize, 0, $font, $text);

        if ($bounds === false) {
            throw new RuntimeException("Monogram yazı tipi ölçülemedi: {$font}");
        }

        return $bounds;
    }

    /**
     * Tuvalde renk ayırır (kanallar 0-255, alfa 0-127 aralığına sıkıştırılır); GD renk ayıramazsa istisna.
     *
     * @param  list<int>  $rgb  Kırmızı, yeşil, mavi.
     */
    private function allocate(GdImage $image, array $rgb, int $alpha = 0): int
    {
        [$red, $green, $blue] = $rgb;
        $color = imagecolorallocatealpha($image, max(0, min(255, $red)), max(0, min(255, $green)), max(0, min(255, $blue)), max(0, min(127, $alpha)));

        if ($color === false) {
            throw new RuntimeException('Tuvalde renk ayrılamadı.');
        }

        return $color;
    }

    /** Monogram metni: ayardan ya da marka adının baş harfinden; gömülü yazı tipinde olmayan harfler bileşik çizilir ya da sadeleştirilir. */
    public function monogram(): string
    {
        $text = trim((string) $this->settings->monogram_text);

        if ($text === '') {
            $text = mb_substr(preg_replace('/[^\p{L}\p{N}]+/u', '', $this->general->brand_name) ?? '', 0, 1);
        }

        $text = mb_strtoupper(mb_substr($text, 0, 2));
        $letters = '';

        foreach (mb_str_split($text) as $character) {
            $letters .= $this->supportedGlyph($character);
        }

        return $letters === '' ? '?' : $letters;
    }

    private function supportedGlyph(string $character): string
    {
        $codepoint = mb_ord($character);

        if (isset(self::COMPOSED_GLYPHS[$character])) {
            return $character;
        }

        if ($codepoint <= self::FONT_MAX_CODEPOINT || in_array($codepoint, self::FONT_EXTRA_CODEPOINTS, true)) {
            return $character;
        }

        $transliterator = class_exists(Transliterator::class) ? Transliterator::create('Any-Latin; Latin-ASCII') : null;
        $plain = $transliterator?->transliterate($character);

        return is_string($plain) && $plain !== '' ? mb_strtoupper(mb_substr($plain, 0, 1)) : '';
    }

    /** Medya kütüphanesindeki kaynak görseli GD'ye yükler; yoksa, bozuksa ya da aşırı büyükse null (monograma düşer). */
    private function loadSource(string $collection): ?GdImage
    {
        if (! array_key_exists($collection, $this->sources)) {
            $this->sources[$collection] = $this->decodeSource($collection);
        }

        return $this->sources[$collection];
    }

    private function decodeSource(string $collection): ?GdImage
    {
        $asset = PwaAsset::query()->where('key', PwaAsset::KEY)->first();
        $media = $asset?->getFirstMedia($collection);

        if ($media === null) {
            return null;
        }

        $path = $media->getPath();

        if (! is_file($path) || filesize($path) > config('pwa.source_max_kilobytes') * 1024) {
            return $this->rejectSource('file_too_large_or_missing');
        }

        $dimensions = @getimagesize($path);

        if ($dimensions === false || max($dimensions[0], $dimensions[1]) > config('pwa.source_max_edge')) {
            return $this->rejectSource('unreadable_or_oversized');
        }

        // Dosya boyutu sıkıştırılmış (düz renk) görsel bombasını engellemez: açılmış piksel alanı ve bellek de sınırlanır.
        $pixels = $dimensions[0] * $dimensions[1];

        if ($pixels > config('pwa.source_max_pixels') || ! $this->fitsInMemory($pixels)) {
            return $this->rejectSource('too_many_pixels');
        }

        $image = @imagecreatefromstring((string) file_get_contents($path));

        if (! $image instanceof GdImage) {
            return $this->rejectSource('decode_failed');
        }

        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        return $image;
    }

    /** Kaynak GD nesnesi + yeniden örnekleme kopyası (piksel başına 4 bayt x 2) kalan belleğe sığıyor mu. */
    private function fitsInMemory(int $pixels): bool
    {
        $limit = (int) ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $pixels * 4 * 2 < $limit - memory_get_usage();
    }

    private function rejectSource(string $reason): null
    {
        logger()->warning('PWA icon source rejected.', ['reason' => $reason]);

        return null;
    }

    /** Şeffaf, alfa kanallı boş tuval. */
    private function blank(int $width, int $height): GdImage
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, $this->allocate($image, [0, 0, 0], 127));

        return $image;
    }

    /** @param  list<int>  $rgb */
    private function fill(GdImage $image, array $rgb, int $width, int $height): void
    {
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $this->allocate($image, $rgb));
    }

    /**
     * Yuvarlatılmış köşeli dolu kare (köşeler şeffaf kalır).
     *
     * @param  list<int>  $rgb
     */
    private function roundedRect(GdImage $image, array $rgb, int $size, int $radius): void
    {
        $color = $this->allocate($image, $rgb);
        $edge = $size - 1;
        $diameter = $radius * 2;

        imagefilledrectangle($image, $radius, 0, $edge - $radius, $edge, $color);
        imagefilledrectangle($image, 0, $radius, $edge, $edge - $radius, $color);

        foreach ([[$radius, $radius], [$edge - $radius, $radius], [$radius, $edge - $radius], [$edge - $radius, $edge - $radius]] as [$cx, $cy]) {
            imagefilledellipse($image, $cx, $cy, $diameter, $diameter, $color);
        }
    }

    private function png(GdImage $image): string
    {
        ob_start();
        imagepng($image, null, 9);

        return (string) ob_get_clean();
    }
}
