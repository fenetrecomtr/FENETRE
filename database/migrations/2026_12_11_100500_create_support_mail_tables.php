<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Gelen posta kutuları, gelen e-posta günlüğü (ekle-yalnız) ve engellenen göndericiler. */
    public function up(): void
    {
        Schema::create('support_mailboxes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('name', 120);
            $table->string('driver', 10);
            $table->string('provider', 16)->nullable();
            $table->string('address', 190)->unique();
            $table->foreignId('queue_id')->constrained('support_queues')->restrictOnDelete();
            // Şifreli saklanır (model cast'i `encrypted`).
            $table->text('webhook_secret')->nullable();
            $table->string('host')->nullable();
            $table->unsignedSmallInteger('port')->nullable();
            $table->string('encryption', 10)->nullable();
            $table->string('username')->nullable();
            $table->text('password')->nullable();
            $table->string('folder', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_polled_at')->nullable();
            $table->timestamp('last_received_at')->nullable();
            $table->string('last_uid', 64)->nullable();
            $table->string('last_error', 255)->nullable();
            $table->unsignedSmallInteger('consecutive_failures')->default(0);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        Schema::create('support_inbound_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mailbox_id')->nullable()->constrained('support_mailboxes')->nullOnDelete();
            $table->string('message_id', 255)->unique();
            $table->string('from_email', 190);
            $table->string('subject', 300);
            $table->string('outcome', 16);
            $table->foreignId('ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->foreignId('message_row_id')->nullable()->constrained('support_messages')->nullOnDelete();
            $table->string('error', 255)->nullable();
            $table->string('raw_path', 255)->nullable();
            $table->timestamp('received_at')->index();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('support_blocked_senders', function (Blueprint $table) {
            $table->id();
            $table->string('type', 8);
            $table->string('value', 190);
            $table->string('reason', 255)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['type', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_blocked_senders');
        Schema::dropIfExists('support_inbound_emails');
        Schema::dropIfExists('support_mailboxes');
    }
};
