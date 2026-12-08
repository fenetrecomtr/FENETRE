<?php

namespace App\Services\Search\Panel;

use App\Models\Dashboard\SearchDocument;
use App\Services\Search\Panel\Documents\SearchDocumentBuilder;
use App\Services\Search\Panel\Documents\SearchDocumentData;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Kaynak kayıtları ile `search_documents` okuma modeli arasındaki tek eşzamanlayıcı. Belge yalnız arama kopyasıdır:
 * kaynak silinince belge de silinir; kaynak yoksa sonuç gösteriminde zaten ikinci kapıda (görüntüleme izni) elenir.
 * Her yazım idempotenttir (aynı kayıt art arda eşzamanlanınca tek satır kalır).
 */
final class SearchDocumentSyncer
{
    public function __construct(private readonly SearchDocumentRegistry $registry) {}

    /** Kaydın belgelerini yeniden kurar; kayıt silinmiş (çöp kutusunda) ise belgelerini kaldırır. */
    public function sync(Model $record): void
    {
        $builder = $this->registry->forModel($record::class);

        if ($builder === null) {
            return;
        }

        if (method_exists($record, 'trashed') && $record->trashed()) {
            $this->remove($builder->type(), (string) $record->getAttribute('public_id'));

            return;
        }

        $this->replace($builder, $builder->build($record), (string) $record->getAttribute('public_id'));
    }

    /** Bir varlığın tüm belgelerini (tüm dillerde) siler. */
    public function remove(SearchEntityType $type, string $publicId): void
    {
        SearchDocument::query()->where('entity_type', $type->value)->where('entity_public_id', $publicId)->get()->each->delete();
    }

    /**
     * Belge listesini yazar, listede olmayan eski dil satırlarını siler (tek işlemde).
     *
     * @param  list<SearchDocumentData>  $documents
     */
    private function replace(SearchDocumentBuilder $builder, array $documents, string $publicId): void
    {
        DB::transaction(function () use ($builder, $documents, $publicId): void {
            foreach ($documents as $document) {
                SearchDocument::query()->updateOrCreate(
                    ['entity_type' => $builder->type()->value, 'entity_public_id' => $publicId, 'locale' => $document->locale],
                    $document->attributes(),
                );
            }

            SearchDocument::query()
                ->where('entity_type', $builder->type()->value)
                ->where('entity_public_id', $publicId)
                ->whereNotIn('locale', array_map(fn (SearchDocumentData $document): string => $document->locale, $documents) ?: [''])
                ->get()
                ->each->delete();
        });
    }
}
