<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gönderim günlüğü: salt-ekleme kayıt + durum projeksiyonu. İçerik ve alıcı alanları değişmez;
     * alıcı adresi şifreli (`recipient_encrypted`) ve aranabilir özet (`recipient_hash`) olarak saklanır.
     */
    public function up(): void
    {
        Schema::create('comms_outbound_messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('channel', 10);
            $table->string('event', 60)->index();
            $table->foreignId('template_id')->nullable()->constrained('comms_templates')->nullOnDelete();
            $table->unsignedInteger('template_version')->nullable();
            $table->string('locale', 5);
            $table->string('category', 20)->index();
            $table->string('severity', 10);
            $table->string('recipient_type', 20);
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->text('recipient_encrypted');
            $table->char('recipient_hash', 64);
            $table->string('subject', 255)->nullable();
            $table->mediumText('body_html')->nullable();
            $table->mediumText('body_text')->nullable();
            $table->unsignedTinyInteger('sms_segments')->nullable();
            $table->string('sms_encoding', 10)->nullable();
            $table->string('driver', 40)->nullable();
            $table->string('provider_message_id', 120)->nullable()->index();
            $table->string('status', 16)->index();
            $table->timestamp('status_changed_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->string('last_error', 500)->nullable();
            $table->string('idempotency_key', 100)->unique();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->char('batch_ulid', 26)->nullable();
            $table->foreignId('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('is_test')->default(false);
            $table->timestamp('body_purged_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['status', 'created_at']);
            $table->index(['channel', 'created_at']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['recipient_hash', 'created_at']);
            $table->index(['recipient_type', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_outbound_messages');
    }
};
