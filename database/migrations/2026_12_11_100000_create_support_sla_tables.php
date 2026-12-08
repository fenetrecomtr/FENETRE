<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** SLA politikaları, öncelik başına hedefleri ve çalışma takvimini bozan tatiller. */
    public function up(): void
    {
        Schema::create('support_sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_default')->default(false);
            // Tek varsayılan politika: yalnız `is_default` iken 1, aksi halde NULL (UNIQUE NULL'ları çoğaltır).
            $table->unsignedTinyInteger('default_flag')->nullable()->storedAs('IF(`is_default`, 1, NULL)')->unique();
            $table->foreignId('plan_id')->nullable()->unique()->constrained('plans')->nullOnDelete();
            $table->boolean('use_business_hours')->default(true);
            $table->unsignedTinyInteger('warning_percent')->default(80);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        Schema::create('support_sla_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained('support_sla_policies')->cascadeOnDelete();
            $table->string('priority', 10);
            $table->unsignedInteger('first_response_minutes');
            $table->unsignedInteger('resolution_minutes');
            $table->timestamps();
            $table->unique(['policy_id', 'priority']);
        });

        Schema::create('support_holidays', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->date('date');
            $table->boolean('is_recurring_yearly')->default(false);
            // Yarım gün tatilde bu saatte kapanılır; null ise gün tamamen kapalıdır.
            $table->time('half_day_closes_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['date', 'is_recurring_yearly']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_holidays');
        Schema::dropIfExists('support_sla_targets');
        Schema::dropIfExists('support_sla_policies');
    }
};
