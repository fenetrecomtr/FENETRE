<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Gelişmiş liste filtrelerinde kullanılan kolonlar için dizinler. */
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->index('country_code');
            $table->index('city');
            $table->index('locale');
            $table->index('created_at');
            $table->index('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex(['country_code']);
            $table->dropIndex(['city']);
            $table->dropIndex(['locale']);
            $table->dropIndex(['created_at']);
            $table->dropIndex(['updated_at']);
        });
    }
};
