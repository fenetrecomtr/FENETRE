<?php

namespace App\Site\Search;

use App\Models\Cms\CatalogProfile;
use App\Models\Cms\FaqItem;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\SiteSearchDocument;
use App\Site\Search\Data\SearchDocumentData;
use App\Site\Search\Engines\SearchEngine;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Arama dizininin tek yazıcısı. Bir içeriğin dildeki durumunu dizinle eşitler: yayımdaysa belgeyi yazar,
 * değilse siler. Tablo satırı her zaman yazılır; harici motor (Meilisearch) ayrıca güncellenir.
 */
final class SearchIndexer
{
    public function __construct(
        private readonly DocumentExtractor $extractor,
        private readonly SearchEngine $engine,
        private readonly QueryNormalizer $normalizer,
    ) {}

    /** İçeriği tek dilde dizinle eşitler. */
    public function sync(Model $content, string $locale): void
    {
        $document = $this->extractor->extract($content, $locale);

        if ($document === null) {
            $this->forget($content, $locale);

            return;
        }

        $this->write($document);
        $this->safely(fn () => $this->engine->index($document));
    }

    /** İçeriği desteklenen tüm dillerde eşitler. */
    public function syncAll(Model $content): void
    {
        foreach (array_keys(config('locales.supported')) as $locale) {
            $this->sync($content, $locale);
        }
    }

    /** İçeriğin belgesini dilden siler (dizinde yoksa sessizce geçer). */
    public function forget(Model $content, string $locale): void
    {
        $rows = SiteSearchDocument::query()
            ->where('source_type', $this->extractor->sourceType($content))
            ->where('source_id', $content->getKey())
            ->where('locale', $locale)
            ->get();

        foreach ($rows as $row) {
            $key = implode('-', [$row->locale, $row->doc_type, $row->source_type, $row->source_id]);
            $row->delete();
            $this->safely(fn () => $this->engine->remove($key));
        }
    }

    /** İçeriğin tüm dillerdeki belgelerini siler. */
    public function forgetAll(Model $content): void
    {
        foreach (array_keys(config('locales.supported')) as $locale) {
            $this->forget($content, $locale);
        }
    }

    /**
     * Dizini yayımlı içerikten baştan kurar: her belge yazılır, artık yayımda olmayan satırlar silinir,
     * harici motor tümüyle yeniden yüklenir.
     *
     * @return int Dizindeki belge sayısı.
     */
    public function rebuild(): int
    {
        $documents = iterator_to_array($this->documents(), false);
        $keep = [];

        foreach ($documents as $document) {
            $keep[] = $this->write($document)->getKey();
        }

        SiteSearchDocument::query()->whereNotIn('id', $keep)->delete();
        $this->engine->rebuild($documents);

        return count($documents);
    }

    /** @return iterable<SearchDocumentData> */
    private function documents(): iterable
    {
        $locales = array_keys(config('locales.supported'));
        $sources = [
            Page::query()->cursor(),
            Post::query()->with(['tags', 'category'])->cursor(),
            CatalogProfile::query()->cursor(),
            FaqItem::query()->with('group')->cursor(),
        ];

        foreach ($sources as $source) {
            foreach ($source as $content) {
                foreach ($locales as $locale) {
                    $document = $this->extractor->extract($content, $locale);

                    if ($document !== null) {
                        yield $document;
                    }
                }
            }
        }
    }

    /**
     * Harici motor çağrısını korur: motor erişilemezse hata raporlanır, içerik yayını ve kayıt akışı bozulmaz;
     * tablo satırı doğrudur ve `site:search-reindex` motoru onarır.
     */
    private function safely(callable $call): void
    {
        try {
            $call();
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    private function write(SearchDocumentData $document): SiteSearchDocument
    {
        return DB::transaction(fn (): SiteSearchDocument => SiteSearchDocument::query()->updateOrCreate(
            [
                'locale' => $document->locale,
                'doc_type' => $document->docType,
                'source_type' => $document->sourceType,
                'source_id' => $document->sourceId,
            ],
            [
                'title' => $document->title,
                'url_path' => $document->urlPath,
                'excerpt' => $document->excerpt,
                'body' => $document->body,
                'headings' => $document->headings !== '' ? $document->headings : null,
                'tags' => $document->tags !== '' ? $document->tags : null,
                'search_text' => ' '.$this->normalizer->fold(implode(' ', [$document->title, $document->headings, $document->tags, $document->excerpt, $document->body])),
                'published_at' => $document->publishedAt,
                'boost' => $document->boost,
                'indexed_at' => now(),
            ],
        ));
    }
}
