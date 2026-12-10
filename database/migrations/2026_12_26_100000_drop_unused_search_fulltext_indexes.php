<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Hiçbir sorgu tam metin dizinini kullanmaz: site motoru ve panel araması katlanmış `search_text` sütununda
     * `LIKE '% sözcük%'` ile eşleşir. Kullanılmayan iki FULLTEXT dizini her yazımda büyük metin sütunlarını
     * yeniden indeksler; kaldırılır. Dizin yoksa adım atlanır (yeniden çalıştırılabilir).
     *
     * İlk migration'daki ham `ALTER TABLE` literal tablo adı taşıdığı için DB_PREFIX açıkken çalışmazdı; dizin
     * artık hiç var olmadığından bu risk de kalkar.
     */
    public function up(): void
    {
        if (Schema::hasIndex('site_search_documents', 'site_search_documents_fulltext')) {
            Schema::table('site_search_documents', function (Blueprint $table) {
                $table->dropFullText('site_search_documents_fulltext');
            });
        }

        if (Schema::hasIndex('search_documents', 'search_documents_search_text_fulltext')) {
            Schema::table('search_documents', function (Blueprint $table) {
                $table->dropFullText('search_documents_search_text_fulltext');
            });
        }
    }

    /** Bilerek boş: dizinler hiçbir yerde kullanılmadığı için geri yüklenmez. */
    public function down(): void {}
};
