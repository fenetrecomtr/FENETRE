<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

/** Sağlık testleri için migration kaydı yardımcısı. */
final class OpsMigrations
{
    /**
     * Şema migration'larının sonuncusunu "çalışmamış" yapar. Ayar migration'ları da `migrations` tablosuna yazıldığından
     * yalnızca tablonun son satırını silmek, şema denetiminin göreceği bir kaydı kaldırmayabilir.
     */
    public static function forgetLastSchemaMigration(): void
    {
        $files = array_keys(app('migrator')->getMigrationFiles([database_path('migrations')]));

        DB::table('migrations')->where('migration', end($files))->delete();
    }
}
