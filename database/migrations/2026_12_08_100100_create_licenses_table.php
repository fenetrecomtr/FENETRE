<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Müşteriye satılan lisanslar. Anahtar şifreli saklanır; aramalar `key_hash` (SHA-256) ile yapılır. */
    public function up(): void
    {
        Schema::create('licenses', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('plan_id')->constrained()->restrictOnDelete();
            // Boşsa etkin imza anahtarı kullanılır; doluysa anahtar rotasyonunda bu lisansın bağlı olduğu anahtar.
            $table->foreignId('signing_key_id')->nullable()->constrained('license_signing_keys')->nullOnDelete();
            $table->text('key');
            $table->char('key_hash', 64)->unique();
            $table->string('key_hint', 12);
            $table->string('status', 12)->default('active')->index();
            $table->string('status_reason')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedTinyInteger('grace_days')->nullable();
            $table->unsignedTinyInteger('max_activations')->default(1);
            $table->timestamp('last_check_at')->nullable();
            $table->string('last_check_verdict', 20)->nullable();
            $table->string('reported_version', 32)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->index(['customer_id', 'status']);
            $table->index('last_check_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
