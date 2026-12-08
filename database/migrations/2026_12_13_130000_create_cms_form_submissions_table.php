<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Genel site form kayıtları (iskelet; alım akışı sonraki dalgadadır).
     * Kişisel alanlar şifreli kolonlarda tutulur; ham IP saklanmaz.
     */
    public function up(): void
    {
        Schema::create('cms_form_submissions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('form_key', 40);
            $table->char('locale', 2);
            // `encrypted` cast: kolonlar şifreli metin taşıdığından geniştir.
            $table->text('name');
            $table->text('email');
            // Aranabilir kopya: e-postanın HMAC özeti.
            $table->char('email_hash', 64);
            $table->text('phone')->nullable();
            $table->string('company', 190)->nullable();
            $table->string('subject', 190)->nullable();
            $table->text('message');
            $table->json('payload')->nullable();
            $table->string('consent_version', 20);
            $table->timestamp('consented_at');
            $table->char('ip_hash', 64);
            $table->string('user_agent')->nullable();
            $table->unsignedTinyInteger('spam_score')->default(0);
            $table->string('status', 20)->default('new');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['form_key', 'status', 'created_at']);
            $table->index('email_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_form_submissions');
    }
};
