<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `og_image_media_id` bilerek yabancı anahtarsızdır (okuyucular silinmiş medyada null'u tolere eder), ancak
     * medya kullanım sorgusu (`MediaUsage`) bu sütunda arar; indeks tam tablo taramasını önler.
     */
    public function up(): void
    {
        if (Schema::hasIndex('seo_meta', ['og_image_media_id'])) {
            return;
        }

        Schema::table('seo_meta', function (Blueprint $table) {
            $table->index('og_image_media_id');
        });
    }

    public function down(): void
    {
        Schema::table('seo_meta', function (Blueprint $table) {
            $table->dropIndex(['og_image_media_id']);
        });
    }
};
