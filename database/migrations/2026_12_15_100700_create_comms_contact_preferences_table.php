<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Müşteri / iletişim kişisi abonelik tercihleri (yalnız kapatılabilir kategoriler) ve onay kanıtı. */
    public function up(): void
    {
        Schema::create('comms_contact_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('contact_type', 20);
            $table->unsignedBigInteger('contact_id');
            $table->string('category', 20);
            $table->string('channel', 10);
            $table->boolean('is_subscribed');
            $table->string('consent_source', 30)->nullable();
            $table->timestamp('consented_at')->nullable();
            $table->binary('consent_ip', 16)->nullable();
            $table->timestamps();

            $table->unique(['contact_type', 'contact_id', 'category', 'channel'], 'comms_contact_preferences_unique');
            $table->index(['contact_type', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_contact_preferences');
    }
};
