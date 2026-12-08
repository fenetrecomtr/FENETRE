<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lisans cevaplarını imzalayan anahtarların GENEL kısmı. Özel anahtar veritabanında tutulmaz;
     * yapılandırılan anahtar dizininde `{kid}.pem` dosyası olarak yaşar.
     */
    public function up(): void
    {
        Schema::create('license_signing_keys', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('kid', 32)->unique();
            $table->string('algorithm', 20)->default('rsa-sha256');
            $table->text('public_key_pem');
            $table->char('fingerprint', 64)->unique();
            $table->string('status', 10)->index();
            $table->string('min_client_version', 32)->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('retired_at')->nullable();
            // Aynı anda en çok bir etkin anahtar: yalnız `active` satırlar 1 üretir, diğerleri NULL (unique NULL'ları saymaz).
            $table->unsignedTinyInteger('active_flag')->nullable()->virtualAs("IF(status = 'active', 1, NULL)")->unique();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_signing_keys');
    }
};
