<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sağlık sayfası, ayrıntı ucu ve pano widget'ı her denetimin en son sonucunu `MAX(id) ... GROUP BY check_key` ile
     * okur. (check_key, id) dizini bu sorguyu tablo taraması yerine dizin üzerinden (anahtar başına tek okuma) çözer;
     * tablo dakikada 14 satır büyüdüğü için etkisi zamanla artar.
     */
    public function up(): void
    {
        Schema::table('health_check_results', function (Blueprint $table): void {
            $table->index(['check_key', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('health_check_results', function (Blueprint $table): void {
            $table->dropIndex(['check_key', 'id']);
        });
    }
};
