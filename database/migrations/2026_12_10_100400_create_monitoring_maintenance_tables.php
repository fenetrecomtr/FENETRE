<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Bakım pencereleri (tek seferlik veya tekrarlayan) ve seçili izleyicilerle bağlantı tablosu. */
    public function up(): void
    {
        Schema::create('monitoring_maintenance_windows', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->boolean('applies_to_all')->default(false);
            $table->timestamp('starts_at');
            $table->unsignedSmallInteger('duration_minutes');
            $table->string('timezone', 40);
            $table->string('recurrence', 8)->default('none');
            $table->timestamp('recurrence_ends_at')->nullable();
            $table->boolean('suppress_notifications')->default(true);
            $table->boolean('is_public')->default(false);
            $table->json('public_message')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['is_active', 'starts_at']);
        });

        Schema::create('monitoring_maintenance_window_monitor', function (Blueprint $table) {
            $table->foreignId('maintenance_window_id')
                ->constrained('monitoring_maintenance_windows', indexName: 'monitoring_mw_monitor_window_fk')
                ->cascadeOnDelete();
            $table->foreignId('monitor_id')
                ->constrained('monitoring_monitors', indexName: 'monitoring_mw_monitor_monitor_fk')
                ->cascadeOnDelete();

            $table->primary(['maintenance_window_id', 'monitor_id'], 'monitoring_mw_monitor_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_maintenance_window_monitor');
        Schema::dropIfExists('monitoring_maintenance_windows');
    }
};
