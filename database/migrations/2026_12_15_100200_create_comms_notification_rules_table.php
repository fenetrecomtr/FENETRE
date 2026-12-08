<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sistem bildirim kuralı (matris): olay x kitle (rol / müşteri / kişi) x kanal hücresi.
     * `is_locked` hücreyi kullanıcı tercihine kapatır. Satırlar olay kataloğundan tohumlanır.
     */
    public function up(): void
    {
        Schema::create('comms_notification_rules', function (Blueprint $table) {
            $table->id();
            $table->string('event', 60);
            $table->string('audience_type', 20);
            // Rol kitlesinde rol değeri; müşteri/kişi kitlesinde boş metin (NULL olsaydı benzersizlik anahtarı çalışmazdı).
            $table->string('audience_role', 20)->default('');
            $table->string('channel', 10);
            $table->boolean('is_enabled');
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['event', 'audience_type', 'audience_role', 'channel'], 'comms_rules_cell_unique');
            $table->index(['event', 'audience_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_notification_rules');
    }
};
