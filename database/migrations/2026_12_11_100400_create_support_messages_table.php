<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Talep iletileri (ekle-yalnız), izleyiciler, etiket bağlantısı ve müşteri takip bağlantıları. */
    public function up(): void
    {
        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('ticket_id')->constrained('support_tickets')->restrictOnDelete();
            // Birleştirme/bölme öncesi ait olunan talep.
            $table->foreignId('original_ticket_id')->nullable()->constrained('support_tickets')->nullOnDelete();
            $table->string('kind', 10);
            $table->string('direction', 8);
            $table->string('author_type', 10);
            $table->foreignId('author_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_name', 150);
            $table->string('author_email', 190)->nullable();
            $table->string('channel', 12);
            $table->mediumText('body_text');
            // Temizlenmiş (sanitize edilmiş) HTML; ham ileti özel diskte tutulur.
            $table->mediumText('body_html')->nullable();
            $table->string('email_message_id', 255)->nullable()->unique();
            $table->string('in_reply_to', 255)->nullable();
            $table->text('email_references')->nullable();
            $table->timestamp('redacted_at')->nullable();
            $table->timestamp('created_at', 3)->nullable()->index();

            $table->index(['ticket_id', 'created_at']);
            $table->index(['kind', 'created_at']);
        });

        Schema::create('support_ticket_tag', function (Blueprint $table) {
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('support_tags')->cascadeOnDelete();
            $table->primary(['ticket_id', 'tag_id']);
        });

        Schema::create('support_ticket_followers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            // Ajan izleyici (bildirim alır) veya e-posta ile CC (müşteri yanıtlarının kopyası).
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('email', 190)->nullable();
            $table->string('name', 150)->nullable();
            $table->timestamps();
            $table->unique(['ticket_id', 'user_id']);
            $table->unique(['ticket_id', 'email']);
        });
        DB::statement('ALTER TABLE `'.DB::getTablePrefix().'support_ticket_followers` ADD CONSTRAINT `support_ticket_followers_target_check` CHECK (`user_id` IS NOT NULL OR `email` IS NOT NULL)');

        Schema::create('support_access_tokens', function (Blueprint $table) {
            $table->id();
            // `lookup` kapsamı bilete bağlı değildir.
            $table->foreignId('ticket_id')->nullable()->constrained('support_tickets')->cascadeOnDelete();
            $table->string('email', 190);
            // Ham jeton yalnız e-postada bulunur; burada SHA-256 özeti saklanır.
            $table->char('token_hash', 64)->unique();
            $table->string('scope', 12);
            $table->timestamp('expires_at')->index();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['ticket_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_access_tokens');
        Schema::dropIfExists('support_ticket_followers');
        Schema::dropIfExists('support_ticket_tag');
        Schema::dropIfExists('support_messages');
    }
};
