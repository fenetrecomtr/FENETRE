<?php

namespace App\Site\Search\Console;

use App\Site\Search\SearchIndexer;
use Illuminate\Console\Command;
use Throwable;

/** Site arama dizinini yayımlı içerikten baştan kurar (zamanlanmış günlük onarım ve ilk kurulum için). */
final class SearchReindexCommand extends Command
{
    protected $signature = 'site:search-reindex';

    protected $description = 'Site arama dizinini yayımlı içerikten yeniden kurar';

    public function handle(SearchIndexer $indexer): int
    {
        try {
            $count = $indexer->rebuild();
        } catch (Throwable $exception) {
            $this->components->error(__('site_search.console.failed', ['reason' => $exception->getMessage()]));

            return self::FAILURE;
        }

        $this->components->info(__('site_search.console.done', ['count' => $count]));

        return self::SUCCESS;
    }
}
