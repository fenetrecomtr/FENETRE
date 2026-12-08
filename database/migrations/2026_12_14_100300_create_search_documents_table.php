<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Yönetim paneli genel araması için denormalize okuma modeli. Gerçek kayıt kaynak tablodadır; bu tablo yalnız
     * arama kopyasıdır ve eşzamanlama işiyle yenilenir. Dile bağlı olmayan belgeler `und` yerel koduyla yazılır
     * (tekil indeks `NULL` davranışına bağlı kalmasın diye).
     */
    public function up(): void
    {
        Schema::create('search_documents', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 20);
            $table->char('entity_public_id', 26);
            $table->char('locale', 5)->default('und');
            $table->string('title');
            $table->string('subtitle')->nullable();
            // E-posta, telefon, alan adı, bilet numarası gibi ek arama alanları (ham lisans anahtarı ASLA girmez).
            $table->text('keywords')->nullable();
            $table->mediumText('body')->nullable();
            // Başlık, alt başlık, anahtar sözcükler ve gövdenin Türkçe duyarlı katlanmış hali: aranan tek alan.
            $table->mediumText('search_text');
            // Sonucu görmek için gereken izin; sorgu kullanıcının izin kümesiyle kısıtlanır.
            $table->string('required_permission', 60);
            $table->unsignedSmallInteger('weight')->default(100);
            $table->timestamp('source_updated_at')->nullable();
            $table->timestamps();

            $table->unique(['entity_type', 'entity_public_id', 'locale'], 'search_documents_entity_locale_unique');
            $table->index('required_permission');
            $table->index(['entity_type', 'source_updated_at']);
            $table->fullText('search_text');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_documents');
    }
};
