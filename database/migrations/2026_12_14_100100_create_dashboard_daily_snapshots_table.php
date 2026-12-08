<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Günlük ölçüm tarihçesi (salt-ekleme): grafik ve eğilim içindir; anlık değer her zaman canlı hesaplanır.
     * Para birimi taşımayan sayaçlar ISO 4217 "para birimi yok" kodu olan `XXX` ile yazılır; böylece tekil indeks
     * `NULL` davranışına bağlı kalmadan günde metrik başına tek satırı garanti eder.
     */
    public function up(): void
    {
        Schema::create('dashboard_daily_snapshots', function (Blueprint $table) {
            $table->id();
            $table->date('snapshot_date');
            $table->string('metric_key', 40);
            $table->char('currency', 3);
            $table->decimal('amount', 19, 4)->nullable();
            $table->unsignedBigInteger('count')->nullable();
            $table->timestamp('captured_at');

            $table->unique(['snapshot_date', 'metric_key', 'currency'], 'dashboard_snapshots_day_metric_currency_unique');
            $table->index(['metric_key', 'snapshot_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dashboard_daily_snapshots');
    }
};
