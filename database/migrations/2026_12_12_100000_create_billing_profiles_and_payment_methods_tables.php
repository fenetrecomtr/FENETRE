<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Müşteri başına faturalama kimliği ve kayıtlı ödeme yöntemi referansları (kart verisi tutulmaz). */
    public function up(): void
    {
        Schema::create('billing_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->unique()->constrained()->restrictOnDelete();
            $table->string('billing_name', 200);
            $table->string('tax_office', 100)->nullable();
            $table->string('tax_id_type', 12)->default('none');
            $table->string('tax_id', 40)->nullable();
            $table->string('tax_id_status', 12)->default('unchecked');
            $table->timestamp('tax_id_checked_at')->nullable();
            $table->char('country_code', 2)->index();
            $table->string('city', 100)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('invoice_email')->nullable();
            $table->char('preferred_currency', 3)->nullable();
            $table->string('locale', 5);
            $table->timestamp('trial_consumed_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['tax_id_type', 'tax_id']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20);
            $table->string('provider_customer_ref', 120)->nullable();
            // Çekim token'ı: uygulama katmanında şifrelenmiş saklanır, günlüğe yazılmaz.
            $table->text('provider_method_ref');
            $table->char('provider_method_hash', 64);
            $table->string('brand', 20)->nullable();
            $table->char('last4', 4)->nullable();
            $table->unsignedTinyInteger('exp_month')->nullable();
            $table->unsignedSmallInteger('exp_year')->nullable();
            $table->boolean('is_default')->default(false);
            $table->string('status', 12)->default('active')->index();
            // Müşteri başına en çok bir etkin varsayılan yöntem: yalnız etkin varsayılan satırda 1, diğerlerinde NULL.
            $table->unsignedTinyInteger('default_flag')->nullable()->virtualAs("IF(is_default AND status = 'active', 1, NULL)");
            $table->timestamps();
            $table->unique(['gateway', 'provider_method_hash']);
            $table->unique(['customer_id', 'default_flag']);
            $table->index(['customer_id', 'is_default']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('billing_profiles');
    }
};
