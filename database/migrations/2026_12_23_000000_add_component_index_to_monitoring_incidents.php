<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `component_id` dış anahtarı yalnız `(component_id, open_key)` tekil indeksine dayanıyordu; MySQL bu indeksin
     * düşürülmesine izin vermediği için bileşen olayları migration'ı geri alınamıyordu. Sütuna kendi düz indeksi eklenir.
     */
    public function up(): void
    {
        if (Schema::hasIndex('monitoring_incidents', ['component_id'])) {
            return;
        }

        Schema::table('monitoring_incidents', function (Blueprint $table) {
            $table->index('component_id');
        });
    }

    /**
     * Bilerek boş: indeks sütunla birlikte düşer; önceki migration'ın geri alınması için o ana kadar yerinde kalmalıdır.
     */
    public function down(): void {}
};
