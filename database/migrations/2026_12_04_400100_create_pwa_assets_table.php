<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tekil kayıt tablosu: medya kütüphanesi bir modele bağlanır, ayar nesnesine bağlanamaz.
 * PWA ikon kaynağı ve ekran görüntüleri bu tek satıra (key = pwa) eklenir. Satır silinmez, yumuşak silme
 * ve yazar kolonları gerekmez; tüm değişiklikler ayar sayfasının etkinlik günlüğüne düşer.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pwa_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 30)->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pwa_assets');
    }
};
