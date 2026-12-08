<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * İzleyici: bir kurulumun sağlık ayarları (yöneticinin yazdığı alanlar) ve durum önbelleği (yalnızca
     * izleme motorunun yazdığı alanlar). Her kurulumun tam bir izleyicisi vardır.
     */
    public function up(): void
    {
        Schema::create('monitoring_monitors', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('installation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('source', 10)->index();

            // Yapılandırma (yönetici).
            $table->boolean('is_enabled')->default(true);
            $table->string('disabled_reason', 120)->nullable();
            $table->boolean('probe_enabled')->default(true);
            $table->string('probe_url', 2048)->nullable();
            $table->string('probe_method', 4)->default('GET');
            $table->string('expected_status', 32)->default('200-299');
            $table->string('expected_keyword', 190)->nullable();
            $table->unsignedSmallInteger('probe_interval_seconds')->nullable();
            $table->unsignedTinyInteger('probe_timeout_seconds')->nullable();
            $table->unsignedInteger('degraded_latency_ms')->nullable();
            $table->unsignedInteger('stale_after_minutes')->nullable();
            $table->decimal('sla_target', 6, 3)->nullable();
            $table->boolean('notifications_enabled')->default(true);
            $table->char('heartbeat_token_hash', 64)->nullable()->unique();
            $table->string('heartbeat_token_hint', 8)->nullable();

            // Durum önbelleği (yalnızca motor yazar).
            $table->string('state', 12)->default('pending');
            $table->string('health', 10)->nullable();
            $table->string('state_reason', 32)->nullable();
            $table->timestamp('state_since', 3)->nullable();
            $table->boolean('is_flapping')->default(false);
            $table->timestamp('flapping_since')->nullable();
            $table->unsignedTinyInteger('flap_score')->default(0);
            $table->unsignedTinyInteger('consecutive_failures')->default(0);
            $table->unsignedTinyInteger('consecutive_successes')->default(0);
            $table->unsignedTinyInteger('consecutive_slow')->default(0);
            $table->timestamp('last_probe_at', 3)->nullable();
            $table->timestamp('last_probe_ok_at', 3)->nullable();
            $table->timestamp('last_passive_at', 3)->nullable();
            $table->timestamp('last_signal_at', 3)->nullable()->index();
            $table->timestamp('next_probe_at', 3)->nullable();
            $table->unsignedInteger('last_latency_ms')->nullable();
            $table->unsignedSmallInteger('last_http_status')->nullable();
            $table->string('last_failure_code', 24)->nullable();
            $table->timestamp('tls_expires_at')->nullable();
            $table->string('reported_version', 32)->nullable();
            // Açık olay bağlantısı (`monitoring_incidents` oluştuktan sonra 100300 migration'ında FK eklenir).
            $table->unsignedBigInteger('open_incident_id')->nullable();

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['is_enabled', 'probe_enabled', 'next_probe_at']);
            $table->index(['state', 'state_since']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_monitors');
    }
};
