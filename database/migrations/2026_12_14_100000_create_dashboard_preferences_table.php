<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kullanıcı başına Kontrol Paneli görünüm tercihi: bileşen sırası/gizleme/genişlik, varsayılan dönem ve para birimi. */
    public function up(): void
    {
        Schema::create('dashboard_preferences', function (Blueprint $table) {
            $table->id();
            // Kullanıcı başına tek satır; kullanıcı silinince tercih de gider.
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // Ana veri değil arayüz tercihi: {"order":[...],"hidden":[...],"spans":{anahtar: sütun}} (yalnız bileşen anahtarları).
            $table->json('layout');
            $table->string('default_range', 20)->default('last_30_days');
            $table->char('default_currency', 3)->nullable();
            // İyimser kilit: aynı kullanıcının iki sekmesi birbirinin kaydını sessizce ezmesin.
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_preferences');
    }
};
