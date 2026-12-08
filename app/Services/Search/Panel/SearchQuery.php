<?php

namespace App\Services\Search\Panel;

use App\Services\Search\SearchEntityType;
use App\Services\Search\SearchTextFolder;

/**
 * Palette yazılan metnin çözümlenmiş hali: önek işleci + aranacak terim.
 *
 * İşleçler: `>` yalnız eylemler, `/` yalnız gezinme, `@` müşteriler, `#` biletler, `!` lisanslar.
 * Girdi istemci kontrollüdür: kontrol karakterleri temizlenir ve uzunluk sınırlanır.
 */
final readonly class SearchQuery
{
    /** Aranan metnin en çok karakter sayısı. */
    public const MAX_LENGTH = 100;

    /** İşleç => kayıt araması varlık türü (null: kayıt araması yapılmaz, yalnız ilgili bölüm). */
    private const OPERATORS = ['>' => null, '/' => null, '@' => SearchEntityType::Customer, '#' => SearchEntityType::Ticket, '!' => SearchEntityType::License];

    private function __construct(
        public string $operator,
        public string $term,
        public string $folded,
        public ?SearchEntityType $only,
    ) {}

    public static function parse(string $raw): self
    {
        $clean = trim(mb_substr((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $raw), 0, self::MAX_LENGTH));
        $operator = '';

        if ($clean !== '' && array_key_exists($clean[0], self::OPERATORS)) {
            $operator = $clean[0];
            $clean = trim(mb_substr($clean, 1));
        }

        return new self($operator, $clean, self::withoutWildcards(SearchTextFolder::fold($clean)), self::OPERATORS[$operator] ?? null);
    }

    /**
     * Veritabanı motoru terimi `LIKE '%terim%'` içine koyar; `%`, `_` ve `\` joker/kaçış olarak yorumlanır ve `%%`
     * gibi bir girdi tüm izinli belgeleri döndürürdü. Bu karakterler aranabilir veri değildir: terimden atılır.
     */
    private static function withoutWildcards(string $folded): string
    {
        return trim((string) preg_replace('/[%_\\\\]+/u', ' ', $folded));
    }

    /** Terim yeterince uzun mu? (Kısa sorgu veritabanına gitmez.) */
    public function isSearchable(): bool
    {
        return mb_strlen($this->folded) >= (int) config('panel.search.min_chars', 2);
    }

    /** Bu işleç kayıt aramasını kapatıyor mu? (`>` ve `/` yalnız eylem/gezinme gösterir.) */
    public function excludesRecords(): bool
    {
        return $this->operator === '>' || $this->operator === '/';
    }

    /** Verilen bölüm bu sorguda gösterilir mi? */
    public function showsSection(string $section): bool
    {
        return match ($this->operator) {
            '>' => $section === 'actions',
            '/' => in_array($section, ['navigation', 'settings'], true),
            '@', '#', '!' => $section === 'records',
            default => true,
        };
    }
}
