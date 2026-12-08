<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Saatlik ve günlük özetler: uptime ve gecikme grafiklerinin kaynağı. Aynı dilim yeniden hesaplanabilir
     * (benzersiz anahtar üzerinden güncellenir). Sayaçlarda `total = ok + slow + failed + maintenance`.
     */
    public function up(): void
    {
        Schema::create('monitoring_rollups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained('monitoring_monitors')->cascadeOnDelete();
            $table->string('granularity', 4);
            $table->timestamp('bucket_start');
            $table->unsignedInteger('total_count')->default(0);
            $table->unsignedInteger('ok_count')->default(0);
            $table->unsignedInteger('slow_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('maintenance_count')->default(0);
            $table->unsignedBigInteger('latency_sum_ms')->default(0);
            $table->unsignedInteger('latency_count')->default(0);
            $table->unsignedInteger('latency_min_ms')->nullable();
            $table->unsignedInteger('latency_max_ms')->nullable();
            $table->unsignedInteger('latency_p95_ms')->nullable();
            $table->timestamp('computed_at');

            $table->unique(['monitor_id', 'granularity', 'bucket_start']);
            $table->index(['granularity', 'bucket_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_rollups');
    }
};
