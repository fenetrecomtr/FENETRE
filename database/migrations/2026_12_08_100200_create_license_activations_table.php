<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Lisansın alan adı bağları. Bağ sıfırlanınca silinmez, `released` olur (izlenebilirlik). */
    public function up(): void
    {
        Schema::create('license_activations', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('license_id')->constrained()->restrictOnDelete();
            $table->foreignId('installation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('domain', 190)->index();
            $table->string('status', 10);
            $table->timestamp('first_activated_at');
            $table->timestamp('last_activated_at');
            $table->timestamp('last_seen_at');
            $table->string('last_ip', 45)->nullable();
            $table->string('reported_version', 32)->nullable();
            $table->unsignedInteger('activation_count')->default(1);
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('release_reason')->nullable();
            // Bir alan adı aynı anda yalnız tek AKTİF bağa sahip olabilir (son savunma; servis katmanı da denetler).
            $table->string('active_domain', 190)->nullable()->virtualAs("IF(status = 'active', domain, NULL)")->unique();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['license_id', 'domain']);
            $table->index(['status', 'last_seen_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('license_activations');
    }
};
