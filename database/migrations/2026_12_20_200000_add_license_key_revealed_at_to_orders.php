<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lisans anahtarının ödeme sonucu sayfasında ilk gösterildiği an (önbellek temizlense de "bir kez göster" korunur). */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('license_key_revealed_at')->nullable()->after('fulfilled_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('license_key_revealed_at');
        });
    }
};
