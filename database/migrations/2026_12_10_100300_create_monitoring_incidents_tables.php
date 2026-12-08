<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Olaylar ve güncelleme zinciri. Bir izleyicinin aynı anda en çok bir açık olayı olabilir: `open_key`
     * üretilmiş sütunu çözülmemiş olaylarda 1, çözülmüşlerde NULL'dur; (izleyici, open_key) benzersizdir.
     */
    public function up(): void
    {
        Schema::create('monitoring_incidents', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('monitor_id')->constrained('monitoring_monitors')->restrictOnDelete();
            $table->string('type', 12);
            $table->string('peak_state', 12);
            $table->string('status', 14)->index();
            $table->timestamp('started_at', 3);
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at', 3)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolve_reason', 24)->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->string('last_notified_state', 12)->nullable();
            $table->unsignedSmallInteger('notification_count')->default(0);
            $table->string('root_cause', 32)->nullable();
            $table->boolean('is_public')->default(false);
            $table->text('postmortem')->nullable();
            $table->unsignedTinyInteger('open_key')->nullable()->virtualAs("IF(status <> 'resolved', 1, NULL)");
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unique(['monitor_id', 'open_key']);
            $table->index(['status', 'started_at']);
            $table->index(['monitor_id', 'started_at']);
            $table->index('peak_state');
        });

        Schema::create('monitoring_incident_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('monitoring_incidents')->cascadeOnDelete();
            $table->string('kind', 14);
            // Çevrilebilir metin (dil => metin); sistemin otomatik yazdığı güncellemelerde boş olabilir.
            $table->json('body')->nullable();
            $table->boolean('is_public')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at', 3)->nullable();

            $table->index(['incident_id', 'created_at']);
        });

        // Döngüsel bağlar: izleyici -> açık olay, durum değişimi -> olay.
        Schema::table('monitoring_monitors', function (Blueprint $table) {
            $table->foreign('open_incident_id')->references('id')->on('monitoring_incidents')->nullOnDelete();
        });

        Schema::table('monitoring_state_changes', function (Blueprint $table) {
            $table->foreign('incident_id')->references('id')->on('monitoring_incidents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('monitoring_state_changes', function (Blueprint $table) {
            $table->dropForeign(['incident_id']);
        });

        Schema::table('monitoring_monitors', function (Blueprint $table) {
            $table->dropForeign(['open_incident_id']);
        });

        Schema::dropIfExists('monitoring_incident_updates');
        Schema::dropIfExists('monitoring_incidents');
    }
};
