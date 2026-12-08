<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Mesajın gerçek zaman çizelgesi: salt-ekleme; aynı sağlayıcı olayının tekrarı benzersiz anahtarla engellenir. */
    public function up(): void
    {
        Schema::create('comms_message_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('comms_outbound_messages')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('provider_event_id', 120)->nullable();
            $table->string('detail', 500)->nullable();
            $table->timestamp('occurred_at', 3);
            $table->timestamp('created_at')->nullable();

            $table->unique(['message_id', 'type', 'provider_event_id'], 'comms_message_events_dedupe_unique');
            $table->index(['message_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_message_events');
    }
};
