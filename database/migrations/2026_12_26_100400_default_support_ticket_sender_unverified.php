<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `sender_verified` sütununun varsayılanı güvenli tarafa çekilir: açıkça yazılmayan bir talep yolu
     * (ör. bölme) göndereni doğrulanmış saymaz. Mevcut satırlar zaten değer taşıdığından veri değişmez;
     * talep oluşturan kod yolları değeri açıkça yazar.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->boolean('sender_verified')->default(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->boolean('sender_verified')->default(true)->change();
        });
    }
};
