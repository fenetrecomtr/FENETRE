<?php

namespace App\Support\Database;

use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tam geri almadan sonra yeniden kurulum yapılabilsin diye, paketlerden yayımlanan ve `down()` taşımayan migration'ların
 * tabloları kaldırılır. Karar geri alma BİTTİKTEN sonra verilir: migration kaydı tamamen boşsa hiçbir şey kurulu değildir.
 * Geri alma sırasından bağımsızdır (kurulu sistemde eski adlı bir dosya sonraki grupta çalışmış olabilir). Kısmi geri
 * alma, ileri migration ve `--pretend` tablolara dokunmaz.
 */
final class DropPublishedTablesAfterFullReset
{
    private const TABLES = ['media', 'activity_log', 'settings'];

    public function handle(MigrationsEnded $event): void
    {
        if ($event->method !== 'down' || ($event->options['pretend'] ?? false)) {
            return;
        }

        $repository = config('database.migrations');
        $table = (string) (is_array($repository) ? $repository['table'] : $repository);

        if (! Schema::hasTable($table) || DB::table($table)->exists()) {
            return;
        }

        foreach (self::TABLES as $published) {
            Schema::dropIfExists($published);
        }
    }
}
