<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Destek kuyrukları ve kuyruk üyeleri. */
    public function up(): void
    {
        Schema::create('support_queues', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->json('name');
            $table->string('slug', 80)->unique();
            $table->json('description')->nullable();
            $table->boolean('is_default')->default(false);
            // Tek varsayılan kuyruk: yalnız `is_default` iken 1, aksi halde NULL.
            $table->unsignedTinyInteger('default_flag')->nullable()->storedAs('IF(`is_default`, 1, NULL)')->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->string('assignment_strategy', 16)->default('manual');
            $table->foreignId('sla_policy_id')->nullable()->constrained('support_sla_policies')->nullOnDelete();
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('escalation_queue_id')->nullable()->constrained('support_queues')->nullOnDelete();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->string('reply_from_name', 120)->nullable();
            $table->string('reply_from_address', 190)->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        Schema::create('support_queue_members', function (Blueprint $table) {
            $table->foreignId('queue_id')->constrained('support_queues')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_available')->default(true);
            // null = sınırsız
            $table->unsignedSmallInteger('max_open_tickets')->nullable();
            $table->timestamp('last_assigned_at')->nullable();
            $table->timestamps();
            $table->primary(['queue_id', 'user_id']);
            $table->index('user_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_queue_members');
        Schema::dropIfExists('support_queues');
    }
};
