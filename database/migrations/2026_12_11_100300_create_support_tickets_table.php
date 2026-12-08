<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Destek talepleri ve yıllık numara sayacı.
     * `license_id` sütunu lisans tabloları hazır olduktan sonra ayrı bir migration ile eklenir.
     */
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();

            // Kimlik
            $table->string('ticket_no', 24)->unique();
            $table->char('idempotency_key', 64)->nullable()->unique();
            $table->string('subject', 200);
            $table->string('type', 12)->default('question');
            $table->string('status', 12)->default('new')->index();
            $table->string('priority', 10)->default('normal')->index();
            $table->string('channel', 12)->index();
            $table->foreignId('queue_id')->constrained('support_queues')->restrictOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('support_categories')->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->index()->constrained('users')->nullOnDelete();

            // Bağlam
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('contact_id')->nullable()->constrained('customer_contacts')->nullOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained('installations')->nullOnDelete();
            $table->string('requester_name', 150);
            $table->string('requester_email', 190)->index();
            $table->string('requester_locale', 5)->nullable();
            $table->string('reported_version', 32)->nullable();
            $table->string('reported_domain', 253)->nullable();

            // SLA
            $table->foreignId('sla_policy_id')->nullable()->constrained('support_sla_policies')->nullOnDelete();
            $table->timestamp('first_response_due_at')->nullable()->index();
            $table->timestamp('resolution_due_at')->nullable()->index();
            $table->timestamp('first_responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('sla_paused_at')->nullable();
            $table->timestamp('first_response_warned_at')->nullable();
            $table->timestamp('resolution_warned_at')->nullable();
            $table->timestamp('first_response_breached_at')->nullable();
            $table->timestamp('resolution_breached_at')->nullable();
            $table->unsignedSmallInteger('reopened_count')->default(0);

            // Akış
            $table->timestamp('last_customer_message_at')->nullable();
            $table->timestamp('last_agent_message_at')->nullable();
            $table->timestamp('last_activity_at')->nullable()->index();
            $table->foreignId('merged_into_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->foreignId('split_from_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->foreignId('follow_up_of_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->boolean('is_spam')->default(false);
            $table->unsignedTinyInteger('spam_score')->nullable();
            // Denormalize sayaç: yalnız servis günceller.
            $table->unsignedInteger('message_count')->default(0);
            // İyimser kilit: her servis yazımında artar.
            $table->unsignedInteger('version')->default(1);
            $table->string('thread_root_message_id', 255)->nullable()->index();

            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->index(['status', 'queue_id', 'assignee_id']);
            $table->index(['is_spam', 'status', 'last_activity_at']);
            $table->index(['customer_id', 'status']);
            $table->index(['requester_email', 'status']);
        });

        Schema::create('support_ticket_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_ticket_counters');
        Schema::dropIfExists('support_tickets');
    }
};
