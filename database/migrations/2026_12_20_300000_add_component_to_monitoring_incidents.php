<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bileşen olayları: durum sayfası bileşeni (müşteri kurulumundan bağımsız) için açılan olay izleyiciye bağlı
     * değildir. `monitor_id` boşalabilir, `component_id` eklenir; bir bileşenin de aynı anda en çok bir açık olayı
     * olur (`open_key` üretilmiş sütunuyla).
     */
    public function up(): void
    {
        Schema::table('monitoring_incidents', function (Blueprint $table) {
            $table->foreignId('monitor_id')->nullable()->change();
            $table->foreignId('component_id')->nullable()->after('monitor_id')->constrained('monitoring_components')->nullOnDelete();

            $table->unique(['component_id', 'open_key']);
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_incidents', function (Blueprint $table) {
            $table->dropUnique(['component_id', 'open_key']);
            $table->dropConstrainedForeignId('component_id');
        });
    }
};
