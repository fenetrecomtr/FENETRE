<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NAME = '0001_01_01_000003_remove_published_tables_on_full_rollback';

    /** Paketlerden yayımlanan migration'ların oluşturduğu ve `down()` taşımadığı tablolar. */
    private const TABLES = ['media', 'activity_log', 'settings'];

    public function up(): void {}

    /**
     * Tam geri alma sonrasında yeniden kurulum yapılabilsin diye geride kalan tablolar kaldırılır. Yalnız daha yeni hiçbir
     * migration kayıtlı değilken çalışır: kurulu bir sistemde bu dosyanın tek başına geri alınması hiçbir şeye dokunmaz.
     */
    public function down(): void
    {
        $repository = (array) config('database.migrations');

        if (DB::table((string) ($repository['table'] ?? 'migrations'))->where('migration', '>', self::NAME)->exists()) {
            return;
        }

        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
};
