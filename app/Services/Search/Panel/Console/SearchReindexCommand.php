<?php

namespace App\Services\Search\Panel\Console;

use App\Models\Dashboard\SearchDocument;
use App\Services\Search\Panel\Documents\SearchDocumentBuilder;
use App\Services\Search\Panel\SearchDocumentRegistry;
use App\Services\Search\Panel\SearchDocumentSyncer;
use App\Services\Search\SearchEntityType;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Panel arama dizinini kaynak kayıtlardan baştan kurar: `search:reindex [--entity=customer] [--chunk=500]`.
 * Önce kaynağı olmayan (yetim) belgeler silinir, sonra kaynaklar dilimlenerek yeniden yazılır. Harici motor
 * (Meilisearch) kullanılıyorsa dizin `scout:import` ile ayrıca doldurulur.
 */
#[Signature('search:reindex {--entity= : Yalnız bu varlık türü (customer, license, ticket, order, invoice, user, installation, page, post)} {--chunk=500 : Dilim boyutu}')]
#[Description('Panel arama dizinini kaynak kayıtlardan baştan kurar')]
final class SearchReindexCommand extends Command
{
    /** Yetim denetiminde kaynağa tek seferde sorulan kimlik sayısı. */
    private const PRUNE_CHUNK = 1000;

    public function handle(SearchDocumentRegistry $registry, SearchDocumentSyncer $syncer): int
    {
        $only = $this->option('entity') === null ? null : SearchEntityType::tryFrom((string) $this->option('entity'));

        if ($this->option('entity') !== null && $only === null) {
            $this->components->error(__('search_panel.command.unknown_entity', ['entity' => (string) $this->option('entity')]));

            return self::INVALID;
        }

        $chunk = max(1, (int) $this->option('chunk'));
        $total = 0;

        foreach ($registry->all() as $key => $builder) {
            if ($only !== null && $only->value !== $key) {
                continue;
            }

            $this->prune($builder->type(), $builder);

            $count = 0;
            $builder->query()->chunkById($chunk, function ($records) use ($syncer, &$count): void {
                foreach ($records as $record) {
                    $this->syncOne($syncer, $record);
                    $count++;
                }
            });

            $this->components->info(trans_choice('search_panel.command.reindexed', $count, ['entity' => $key]));
            $total += $count;
        }

        $this->components->info(trans_choice('search_panel.command.done', $total));

        return self::SUCCESS;
    }

    /**
     * Kaynağı artık olmayan belgeleri siler. Dizindeki kimlikler dilimler hâlinde kaynakta aranır; böylece tüm kaynak
     * kimlikleri tek bir `NOT IN` sorgusuna bağlanmaz.
     */
    private function prune(SearchEntityType $type, SearchDocumentBuilder $builder): void
    {
        $indexed = SearchDocument::query()->where('entity_type', $type->value)->distinct()->pluck('entity_public_id')->all();

        foreach (array_chunk($indexed, self::PRUNE_CHUNK) as $ids) {
            $existing = $builder->query()->toBase()->whereIn('public_id', $ids)->pluck('public_id')->all();
            $orphans = array_values(array_diff($ids, $existing));

            if ($orphans !== []) {
                SearchDocument::query()->where('entity_type', $type->value)->whereIn('entity_public_id', $orphans)->get()->each->delete();
            }
        }
    }

    private function syncOne(SearchDocumentSyncer $syncer, Model $record): void
    {
        try {
            $syncer->sync($record);
        } catch (Throwable $exception) {
            report($exception);
            $this->components->warn(__('search_panel.command.failed', ['id' => (string) $record->getAttribute('public_id')]));
        }
    }
}
