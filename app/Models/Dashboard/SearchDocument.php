<?php

namespace App\Models\Dashboard;

use App\Services\Search\SearchEntityType;
use Carbon\CarbonImmutable;
use Database\Factories\Dashboard\SearchDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Attributes\SearchUsingPrefix;
use Laravel\Scout\EngineManager;
use Laravel\Scout\Searchable;

/**
 * Panel aramasının denormalize okuma modeli (tek Scout dizini). Gerçek kayıt kaynak tablodadır; bu satır yalnız
 * arama kopyasıdır. Ham lisans anahtarı veya `key_hash` bu tabloya HİÇBİR koşulda girmez.
 *
 * @property SearchEntityType $entity_type
 * @property string $search_text
 * @property CarbonImmutable|null $source_updated_at
 */
#[Fillable([
    'entity_type', 'entity_public_id', 'locale', 'title', 'subtitle', 'keywords', 'body', 'search_text',
    'required_permission', 'weight', 'source_updated_at',
])]
class SearchDocument extends Model
{
    /** @use HasFactory<SearchDocumentFactory> */
    use HasFactory, Searchable;

    /** Dile bağlı olmayan belgelerin yerel kodu (ISO 639-2 "belirsiz"). */
    public const LOCALE_NEUTRAL = 'und';

    protected $attributes = [
        'locale' => self::LOCALE_NEUTRAL,
        'weight' => 100,
    ];

    /** Geçici motor değişimi (Meilisearch ulaşılamazsa `database`): yalnız `SearchDocumentSearcher` ayarlar. */
    private static ?string $engineOverride = null;

    /** Verilen işlemi belirtilen Scout motoruyla çalıştırır ve önceki seçime döner. */
    public static function usingEngine(string $engine, callable $callback): mixed
    {
        $previous = self::$engineOverride;
        self::$engineOverride = $engine;

        try {
            return $callback();
        } finally {
            self::$engineOverride = $previous;
        }
    }

    public function searchableUsing(): mixed
    {
        return app(EngineManager::class)->engine(self::$engineOverride);
    }

    protected function casts(): array
    {
        return [
            'entity_type' => SearchEntityType::class,
            'weight' => 'integer',
            'source_updated_at' => 'immutable_datetime',
        ];
    }

    /** Dizin adı; `SCOUT_PREFIX` ortam başına ön ek ekler. */
    public function searchableAs(): string
    {
        return 'panel_search';
    }

    /**
     * Dizine giren alanlar. Veritabanı motoru bu anahtarların TÜMÜNDE metin araması yapar; bu yüzden yalnız
     * metin sütunları döner. Harici motorlar (Meilisearch) süzgeç alanlarına da ihtiyaç duyar.
     *
     * @return array<string, mixed>
     */
    #[SearchUsingPrefix(['title'])]
    public function toSearchableArray(): array
    {
        $text = ['title' => $this->title, 'search_text' => $this->search_text];

        if ((self::$engineOverride ?? config('scout.driver')) === 'database') {
            return $text;
        }

        return $text + [
            'required_permission' => $this->required_permission,
            'entity_type' => $this->getAttributeFromArray('entity_type'),
            'locale' => $this->locale,
            'weight' => $this->weight,
            'source_updated_at' => $this->source_updated_at?->getTimestamp(),
        ];
    }
}
