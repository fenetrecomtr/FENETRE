<?php

namespace App\Services\Search\Panel\Documents;

use App\Models\Dashboard\SearchDocument;
use App\Services\Search\SearchEntityType;
use App\Services\Search\SearchTextFolder;
use Carbon\CarbonInterface;

/**
 * Bir kaynak kaydından üretilen tek arama belgesinin değer nesnesi. `search_text` burada, indeksleme ile sorgunun
 * AYNI katlama kuralıyla (`SearchTextFolder`) hazırlanır; ham lisans anahtarı ya da özeti hiçbir koşulda girmez.
 */
final readonly class SearchDocumentData
{
    /** Gövde metninin en çok karakter sayısı (aşan kısım kesilir). */
    private const BODY_LIMIT = 20000;

    public string $searchText;

    /**
     * @param  list<string|null>  $keywords  E-posta, telefon, alan adı, numara gibi ek arama terimleri.
     */
    public function __construct(
        public SearchEntityType $type,
        public string $publicId,
        public string $title,
        public ?string $subtitle,
        public array $keywords,
        public string $requiredPermission,
        public ?CarbonInterface $sourceUpdatedAt,
        public string $locale = SearchDocument::LOCALE_NEUTRAL,
        public ?string $body = null,
        public int $weight = 100,
    ) {
        $keywordText = implode(' ', array_filter($this->keywords, fn (?string $keyword): bool => $keyword !== null && $keyword !== ''));
        $this->searchText = SearchTextFolder::fold(implode(' ', array_filter([
            $title,
            $subtitle,
            $keywordText,
            // Telefon gibi rakam dizileri biçimden bağımsız aransın diye rakamlar ayrıca eklenir.
            SearchTextFolder::digits($keywordText) !== '' ? SearchTextFolder::digits($keywordText) : null,
            $body === null ? null : mb_substr($body, 0, self::BODY_LIMIT),
        ])));
    }

    /**
     * `search_documents` satırına yazılacak sütunlar.
     *
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        return [
            'title' => mb_substr($this->title, 0, 255),
            'subtitle' => $this->subtitle === null ? null : mb_substr($this->subtitle, 0, 255),
            'keywords' => implode(' ', array_filter($this->keywords)) ?: null,
            'body' => $this->body === null ? null : mb_substr($this->body, 0, self::BODY_LIMIT),
            'search_text' => $this->searchText,
            'required_permission' => $this->requiredPermission,
            'weight' => $this->weight,
            'source_updated_at' => $this->sourceUpdatedAt,
        ];
    }
}
