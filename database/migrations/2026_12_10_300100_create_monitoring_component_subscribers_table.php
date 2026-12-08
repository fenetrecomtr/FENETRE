<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Durum sayfası e-posta aboneleri. Adres şifreli saklanır; eşleştirme HMAC özetiyle yapılır (aynı adres iki kez
     * kaydedilmez). Abonelik çift onaylıdır: `pending` -> `confirmed`; çıkış `unsubscribed` olarak iz bırakır.
     */
    public function up(): void
    {
        Schema::create('monitoring_component_subscribers', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->text('email');
            $table->char('email_hash', 64)->unique();
            $table->string('locale', 5);
            $table->string('status', 14)->index();
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitoring_component_subscribers');
    }
};
