<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Site araması sorgu günlüğü: yalnız normalleştirilmiş sorgu ve sayaçlar. Ham sorgu, IP ve kullanıcı bilgisi
     * yazılmaz; sonuçsuz sorgular içerik ve eş anlamlı sözcük önerisi için kullanılır.
     */
    public function up(): void
    {
        Schema::create('site_search_queries', function (Blueprint $table) {
            $table->id();
            $table->char('locale', 2);
            $table->string('query_normalized', 120);
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('zero_results')->default(0);
            $table->timestamp('last_searched_at')->nullable();

            $table->unique(['locale', 'query_normalized']);
            $table->index(['locale', 'zero_results']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_search_queries');
    }
};
