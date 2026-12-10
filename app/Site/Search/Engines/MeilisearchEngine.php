<?php

namespace App\Site\Search\Engines;

use App\Site\Search\Data\SearchDocumentData;
use App\Site\Search\Data\SearchHit;
use App\Site\Search\SearchSettingsApplier;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Meilisearch motoru (canlı): yayımlı içerik tek dizinde (`site_documents`) tutulur, dil ve tür süzgeçle ayrılır.
 * Konuşma REST üzerinden `Http` istemcisiyle yapılır (SDK gerekmez); böylece motor testlerde `Http::fake()` ile
 * doğrulanır. Sunucu adresi ve anahtarı yalnız ortam yapılandırmasından okunur.
 */
final class MeilisearchEngine implements SearchEngine
{
    /** Dizine tek istekte gönderilen en çok belge. */
    private const BATCH_SIZE = 500;

    private const INDEX_NAME = 'site_documents';

    /** Yeniden kurmada belgelerin önce yüklendiği geçici dizin (takastan sonra silinir). */
    private const TEMPORARY_INDEX_NAME = 'site_documents_tmp';

    private const TIMEOUT_SECONDS = 5;

    public function __construct(private readonly SearchSettingsApplier $settings) {}

    public function index(SearchDocumentData $document): void
    {
        $this->client()->post($this->path('documents').'?primaryKey=id', [$this->payload($document)])->throw();
    }

    public function remove(string $key): void
    {
        $this->client()->delete($this->path('documents/'.rawurlencode($key)))->throw();
    }

    /**
     * Dizini kesintisiz yeniden kurar: belgeler geçici dizine (`site_documents_tmp`) yüklenir, ardından `swap-indexes` ile
     * canlı dizinle yer değiştirilir ve eski içerik silinir. Meilisearch görevleri sırayla işler; takas, yüklemelerin arkasına
     * kuyruklanır. Yükleme yarıda kalırsa canlı dizine dokunulmamıştır (arama eski içerikle çalışmaya devam eder).
     */
    public function rebuild(iterable $documents): void
    {
        $temporary = $this->path('', self::TEMPORARY_INDEX_NAME);

        $this->client()->delete(rtrim($temporary, '/'))->throw();
        $this->client()->patch($temporary.'settings', $this->settings->payload())->throw();

        $batch = [];

        foreach ($documents as $document) {
            $batch[] = $this->payload($document);

            if (count($batch) === self::BATCH_SIZE) {
                $this->client()->post($temporary.'documents?primaryKey=id', $batch)->throw();
                $batch = [];
            }
        }

        if ($batch !== []) {
            $this->client()->post($temporary.'documents?primaryKey=id', $batch)->throw();
        }

        // Canlı dizin ilk kurulumda yoktur: ayar uygulaması onu oluşturur; takas iki dizinin de var olmasını ister.
        $this->client()->patch($this->path('settings'), $this->settings->payload())->throw();
        $this->client()->post('/swap-indexes', [['indexes' => [$this->indexUid(self::INDEX_NAME), $this->indexUid(self::TEMPORARY_INDEX_NAME)]]])->throw();
        $this->client()->delete(rtrim($temporary, '/'))->throw();
    }

    public function search(string $locale, array $groups, ?string $type, int $limit): array
    {
        if ($groups === []) {
            return [];
        }

        $filter = ['locale = "'.$locale.'"'];

        if ($type !== null) {
            $filter[] = 'doc_type = "'.$type.'"';
        }

        $response = $this->client()->post($this->path('search'), [
            'q' => implode(' ', array_column($groups, 0)),
            'filter' => $filter,
            'limit' => $limit,
            'showRankingScore' => true,
            'attributesToRetrieve' => ['doc_type', 'title', 'url_path', 'excerpt', 'body'],
        ])->throw();

        return array_values(array_map(fn (array $hit): SearchHit => new SearchHit(
            docType: (string) $hit['doc_type'],
            title: (string) $hit['title'],
            urlPath: (string) $hit['url_path'],
            excerpt: (string) $hit['excerpt'],
            body: (string) ($hit['body'] ?? ''),
            score: (float) ($hit['_rankingScore'] ?? 0),
        ), (array) $response->json('hits', [])));
    }

    /** @return array<string, mixed> */
    private function payload(SearchDocumentData $document): array
    {
        return [
            'id' => $document->key(),
            'locale' => $document->locale,
            'doc_type' => $document->docType,
            'title' => $document->title,
            'url_path' => $document->urlPath,
            'excerpt' => $document->excerpt,
            'body' => $document->body,
            'headings' => $document->headings,
            'tags' => $document->tags,
            'published_at' => $document->publishedAt?->getTimestamp(),
            'boost' => $document->boost,
        ];
    }

    private function client(): PendingRequest
    {
        $request = Http::baseUrl((string) config('scout.meilisearch.host'))
            ->acceptJson()
            ->asJson()
            ->timeout(self::TIMEOUT_SECONDS);

        $key = config('scout.meilisearch.key');

        return filled($key) ? $request->withToken((string) $key) : $request;
    }

    private function path(string $suffix, string $index = self::INDEX_NAME): string
    {
        return '/indexes/'.$this->indexUid($index).'/'.$suffix;
    }

    /** Ön ekli (`scout.prefix`) dizin kimliği. */
    private function indexUid(string $index): string
    {
        return config('scout.prefix').$index;
    }
}
