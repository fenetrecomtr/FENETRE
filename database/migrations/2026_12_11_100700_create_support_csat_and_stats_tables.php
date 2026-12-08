<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Müşteri memnuniyet anketleri ve gecelik özet istatistikler. */
    public function up(): void
    {
        Schema::create('support_csat_responses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            // Çözüm döngüsü: `reopened_count + 1`; döngü başına tek anket.
            $table->unsignedSmallInteger('cycle');
            $table->char('token_hash', 64)->unique();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            // Anlık görüntü: sonradan atama/kuyruk değişse de rapor bozulmaz.
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('queue_id')->nullable()->constrained('support_queues')->nullOnDelete();
            $table->timestamps();
            $table->unique(['ticket_id', 'cycle']);
        });
        DB::statement('ALTER TABLE `'.DB::getTablePrefix().'support_csat_responses` ADD CONSTRAINT `support_csat_responses_rating_check` CHECK (`rating` IS NULL OR `rating` BETWEEN 1 AND 5)');

        Schema::create('support_daily_stats', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            // null = tüm kuyruklar.
            $table->foreignId('queue_id')->nullable()->constrained('support_queues')->cascadeOnDelete();
            // Sanal sütun: UNIQUE içinde null kuyruğu (tümü) tek satıra indirger.
            $table->unsignedBigInteger('queue_key')->virtualAs('COALESCE(`queue_id`, 0)');
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('resolved')->default(0);
            $table->unsignedInteger('reopened')->default(0);
            $table->unsignedInteger('first_response_p50_seconds')->nullable();
            $table->unsignedInteger('first_response_p90_seconds')->nullable();
            $table->unsignedInteger('resolution_p50_seconds')->nullable();
            $table->unsignedInteger('sla_first_met')->default(0);
            $table->unsignedInteger('sla_first_total')->default(0);
            $table->unsignedInteger('sla_resolution_met')->default(0);
            $table->unsignedInteger('sla_resolution_total')->default(0);
            $table->unsignedInteger('csat_sum')->default(0);
            $table->unsignedInteger('csat_count')->default(0);
            $table->timestamps();
            $table->unique(['date', 'queue_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_daily_stats');
        Schema::dropIfExists('support_csat_responses');
    }
};
