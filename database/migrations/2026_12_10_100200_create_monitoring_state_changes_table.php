<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Görünen durum değişimleri (zaman çizelgesi, kesinti süresi hesabı, canlı akış kaynağı): salt-ekleme.
     * `incident_id` FK'si olay tablosu oluştuktan sonra 100300 migration'ında eklenir.
     */
    public function up(): void
    {
        Schema::create('monitoring_state_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('monitor_id')->constrained('monitoring_monitors')->cascadeOnDelete();
            $table->string('from_state', 12)->nullable();
            $table->string('to_state', 12);
            $table->string('from_health', 10)->nullable();
            $table->string('to_health', 10)->nullable();
            $table->string('reason', 32);
            $table->timestamp('changed_at', 3);
            $table->unsignedBigInteger('incident_id')->nullable()->index();
            $table->unsignedInteger('latency_ms')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->string('failure_code', 24)->nullable();
            $table->boolean('is_confirmed')->default(true);

            $table->index(['monitor_id', 'changed_at']);
            $table->index(['to_state', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_state_changes');
    }
};
