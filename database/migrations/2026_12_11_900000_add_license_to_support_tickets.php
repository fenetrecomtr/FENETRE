<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lisans tabloları var olduktan sonra çalışır: ERP üzerinden açılan talepler lisansa bağlanır ve ERP ucu
     * yalnız ilgili lisansın taleplerini listeler. Lisans silinirse talep kalır, bağ boşalır.
     */
    public function up(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->foreignId('license_id')->nullable()->after('installation_id')->constrained('licenses')->nullOnDelete();
            $table->index(['license_id', 'last_activity_at']);
        });
    }

    public function down(): void
    {
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropForeign(['license_id']);
            $table->dropIndex(['license_id', 'last_activity_at']);
            $table->dropColumn('license_id');
        });
    }
};
