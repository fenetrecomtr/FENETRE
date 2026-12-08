<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bildirim şablonları: olay anahtarı + kanal başına tek satır; metin alanları 5 dilli (spatie/laravel-translatable JSON).
     * Varsayılan içerik `lang/{dil}/notification_events.php` dosyasından tohumlanır.
     */
    public function up(): void
    {
        Schema::create('comms_templates', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('event', 60);
            $table->string('channel', 10);
            $table->json('subject')->nullable();
            $table->json('body');
            $table->json('action_label')->nullable();
            $table->string('action_url_template', 255)->nullable();
            $table->json('preheader')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(true);
            $table->timestamp('customized_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();

            $table->unique(['event', 'channel']);
            $table->index(['channel', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comms_templates');
    }
};
