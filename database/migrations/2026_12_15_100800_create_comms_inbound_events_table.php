<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Gelen sağlayıcı webhook'larının idempotensi ve kanıtı; ham gövde saklanmaz, yalnız özeti tutulur. */
    public function up(): void
    {
        Schema::create('comms_inbound_events', function (Blueprint $table) {
            $table->id();
            $table->string('source', 20);
            $table->string('provider_event_id', 150);
            $table->char('payload_hash', 64);
            $table->timestamp('received_at', 3);
            $table->timestamp('processed_at')->nullable();
            $table->string('result', 20);

            $table->unique(['source', 'provider_event_id']);
            $table->index('received_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_inbound_events');
    }
};
