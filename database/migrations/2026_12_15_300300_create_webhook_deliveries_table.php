<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Webhook teslimat günlüğü (salt-ekleme; tek istisna deneme sonucu güncellemesi). `public_id` = `X-Webhook-Id`;
| `event_id` aynı olayın tüm teslimatlarında ve yeniden oynatmalarında aynıdır (alıcı tarafında tekilleştirme).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 26)->unique();
            $table->foreignId('webhook_endpoint_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60);
            $table->char('event_id', 26);
            $table->mediumText('payload')->nullable();
            $table->unsignedTinyInteger('attempt')->default(0);
            $table->string('status', 12)->default('pending');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->string('response_body', 2048)->nullable();
            $table->string('error', 300)->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamp('next_attempt_at')->nullable()->index();
            $table->foreignId('replay_of_id')->nullable()->constrained('webhook_deliveries')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('delivered_at')->nullable();

            $table->index(['webhook_endpoint_id', 'created_at']);
            $table->index(['status', 'next_attempt_at']);
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
