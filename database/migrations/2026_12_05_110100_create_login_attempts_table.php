<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Giriş denemeleri (salt-ekleme). Ham e-posta saklanmaz; yalnızca SHA-256 özeti tutulur.
     * Saldırı analizi içindir, süresi dolan kayıtlar `security:prune` ile silinir.
     */
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->char('email_hash', 64)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->index();
            $table->string('user_agent', 255)->nullable();
            $table->string('outcome', 24)->index();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_attempts');
    }
};
