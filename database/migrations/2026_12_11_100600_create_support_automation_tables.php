<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Hazır yanıtlar ve atama/yönlendirme kuralları. */
    public function up(): void
    {
        Schema::create('support_canned_responses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->json('title');
            $table->json('body');
            $table->string('shortcut', 40)->nullable();
            $table->string('scope', 8);
            $table->foreignId('owner_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('queue_id')->nullable()->constrained('support_queues')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('usage_count')->default(0);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->unique(['owner_id', 'shortcut']);
        });

        Schema::create('support_assignment_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('event', 16);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('stop_on_match')->default(false);
            // Kural tanımı bir yapılandırmadır (ana veri değil); `RuleDefinitionValidator` doğrular.
            $table->json('conditions');
            $table->json('actions');
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['event', 'is_active', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_assignment_rules');
        Schema::dropIfExists('support_canned_responses');
    }
};
