<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/* Bir webhook ucunun abone olduğu olaylar (normalize; her olay açıkça seçilir, "tümü" yoktur). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_endpoint_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('webhook_endpoint_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60);
            $table->timestamp('created_at')->nullable();

            $table->unique(['webhook_endpoint_id', 'event']);
            $table->index('event');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_endpoint_events');
    }
};
