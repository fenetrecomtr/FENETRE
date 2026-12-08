<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ham denetim sonuçları: salt-ekleme; kısa süre saklanır, saatlik/günlük özetlere dönüştürülür. */
    public function up(): void
    {
        Schema::create('monitoring_probe_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained('monitoring_monitors')->cascadeOnDelete();
            $table->timestamp('checked_at', 3);
            $table->string('outcome', 6);
            $table->string('failure_code', 24)->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedInteger('ttfb_ms')->nullable();
            $table->unsignedSmallInteger('dns_ms')->nullable();
            $table->unsignedSmallInteger('connect_ms')->nullable();
            $table->unsignedSmallInteger('tls_ms')->nullable();
            $table->string('resolved_ip', 45)->nullable();
            $table->boolean('in_maintenance')->default(false);
            $table->boolean('is_retry')->default(false);
            // Çok konumlu denetime ileri uyum: bugün tek düğüm (`primary`).
            $table->string('node', 24)->default('primary');

            $table->index(['monitor_id', 'checked_at']);
            $table->index('checked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_probe_results');
    }
};
