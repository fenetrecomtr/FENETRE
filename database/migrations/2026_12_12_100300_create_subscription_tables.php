<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Abonelikler ve kalemleri (dondurulmuş net birim fiyatlarıyla). */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            // Lisans tablosu ayrı veri katmanında oluşur; yabancı anahtar lisans bağlantı migration'ıyla eklenir.
            $table->unsignedBigInteger('license_id')->nullable()->index();
            $table->char('currency', 3);
            $table->string('billing_period', 20);
            $table->string('status', 12)->index();
            $table->string('collection_method', 20);
            $table->string('gateway', 20);
            $table->foreignId('default_payment_method_id')->nullable()->constrained('payment_methods')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('trial_ends_at')->nullable();
            // Ödenmiş dönem: `current_period_end` ödenmiş bitiş anıdır.
            $table->timestamp('current_period_start');
            $table->timestamp('current_period_end');
            $table->timestamp('next_invoice_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason', 60)->nullable();
            $table->string('cancel_note')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $table->unsignedSmallInteger('coupon_cycles_remaining')->nullable();
            $table->unsignedTinyInteger('renewal_attempts')->default(0);
            $table->string('last_failure_code', 60)->nullable();
            $table->timestamp('past_due_since')->nullable();
            // Bir lisansın en çok BİR canlı aboneliği olur: yalnız canlı durumlarda lisans kimliği, diğerlerinde NULL.
            $table->unsignedBigInteger('active_license_key')->nullable()
                ->virtualAs("IF(status IN ('trialing', 'active', 'past_due', 'unpaid'), license_id, NULL)");
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique('active_license_key');
            $table->index(['status', 'current_period_end']);
            $table->index(['status', 'next_invoice_at']);
            $table->index(['customer_id', 'status']);
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->string('kind', 10);
            $table->foreignId('plan_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('quantity')->default(1);
            // Satın alma anında dondurulan net birim fiyat; katalog fiyatı değişse bu değişmez.
            $table->decimal('unit_amount', 19, 4);
            $table->decimal('pending_unit_amount', 19, 4)->nullable();
            $table->timestamp('pending_effective_at')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamp('added_at');
            $table->timestamp('removal_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->string('removal_reason', 60)->nullable();
            // Karşılanan lisans yetki satırı (lisans veri katmanı sonradan bağlanır).
            $table->unsignedBigInteger('license_module_id')->nullable()->index();
            // Aynı abonelikte aynı plan/modül iki kez canlı olamaz: kaldırılmış kalemler NULL üretir.
            $table->string('item_ref', 40)->nullable()
                ->virtualAs("IF(status <> 'removed', CONCAT(kind, ':', COALESCE(plan_id, module_id)), NULL)");
            $table->timestamps();
            $table->unique(['subscription_id', 'item_ref']);
            $table->index(['subscription_id', 'status']);
        });

        $items = Schema::getConnection()->getSchemaGrammar()->wrapTable('subscription_items');
        DB::statement("ALTER TABLE {$items} ADD CONSTRAINT subscription_items_kind_target CHECK ((kind = 'plan' AND plan_id IS NOT NULL AND module_id IS NULL) OR (kind = 'module' AND module_id IS NOT NULL AND plan_id IS NULL))");
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
    }
};
