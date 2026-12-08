<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Davet belirteçleri: `password_reset_tokens` ile aynı yapıda ayrı tablo. Davet bağlantısı uzun (72 saat),
     * "parolamı unuttum" bağlantısı kısa (60 dakika) ömürlüdür; ayrı tablo iki ömrü birbirine karıştırmaz.
     */
    public function up(): void
    {
        Schema::create('invitation_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invitation_tokens');
    }
};
