<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lisans API çağrı günlüğü (salt-ekleme). Ham lisans anahtarı ASLA yazılmaz; yalnız sunulan anahtarın
     * SHA-256 özeti saklanır. Satırlar yalnız saklama süresi dolunca budama işiyle silinir.
     */
    public function up(): void
    {
        Schema::create('license_check_logs', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('endpoint', 20)->index();
            $table->foreignId('license_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('activation_id')->nullable()->constrained('license_activations')->nullOnDelete();
            $table->foreignId('release_id')->nullable()->constrained('license_releases')->nullOnDelete();
            $table->char('key_hash', 64)->nullable();
            $table->string('domain', 190)->nullable()->index();
            $table->string('outcome', 24)->index();
            $table->unsignedSmallInteger('http_status');
            $table->string('client_version', 32)->nullable();
            $table->string('ip', 45);
            $table->string('user_agent')->nullable();
            $table->char('request_id', 26);
            $table->unsignedInteger('duration_ms');
            $table->timestamp('created_at')->index();
            $table->index(['license_id', 'created_at']);
            $table->index(['endpoint', 'created_at']);
            $table->index(['outcome', 'created_at']);
            $table->index(['ip', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_check_logs');
    }
};
