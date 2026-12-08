<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Genel site arama dizini: yayımlı içeriğin dil başına tek satırlık düz metin kopyası.
     * Taslak, arşiv ve iç içerik buraya hiç girmez; satırlar yayın olaylarıyla yazılır ve silinir.
     */
    public function up(): void
    {
        Schema::create('site_search_documents', function (Blueprint $table) {
            $table->id();
            $table->char('locale', 2);
            // page | post | catalog | faq
            $table->string('doc_type', 20);
            // Kaynağın çok biçimli takma adı (`cms_page`, `cms_post`, `cms_catalog_profile`, `cms_faq_item`).
            $table->string('source_type', 40);
            $table->unsignedBigInteger('source_id');
            $table->string('title', 255);
            $table->string('url_path', 255);
            $table->string('excerpt', 500)->default('');
            $table->mediumText('body');
            $table->text('headings')->nullable();
            $table->string('tags', 255)->nullable();
            // Başlık, özet, başlıklar, etiketler ve gövdenin harf/aksan duyarsız katlanmış birleşimi (` sözcük sözcük`).
            $table->mediumText('search_text');
            $table->timestamp('published_at')->nullable();
            $table->smallInteger('boost')->default(0);
            $table->timestamp('indexed_at')->useCurrent();

            $table->unique(['doc_type', 'source_type', 'source_id', 'locale'], 'site_search_documents_source_unique');
            $table->index(['locale', 'doc_type']);
        });

        // MySQL'de ek tam metin dizini; Meilisearch üretim motorudur, bu dizin yalnız veritabanı motorunun yedeğidir.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE site_search_documents ADD FULLTEXT site_search_documents_fulltext (title, excerpt, body)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_search_documents');
    }
};
