<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ödemeler, sağlayıcı olayları, iadeler ve ödeme itirazları. Kart verisi bu tablolara asla girmez. */
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            // Aynı değer sağlayıcıya idempotency anahtarı olarak gider.
            $table->ulid('public_id')->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 16);
            $table->unsignedTinyInteger('attempt_no')->default(1);
            $table->string('gateway', 20);
            $table->string('provider_session_ref', 190)->nullable();
            $table->string('provider_payment_ref', 190)->nullable();
            $table->decimal('amount', 19, 4);
            $table->char('currency', 3);
            $table->string('status', 20)->index();
            $table->string('failure_code', 60)->nullable();
            $table->string('failure_message')->nullable();
            $table->string('card_brand', 20)->nullable();
            $table->char('card_last4', 4)->nullable();
            $table->boolean('three_ds')->nullable();
            $table->decimal('fee_amount', 19, 4)->nullable();
            // Ödeme anındaki kur anlık görüntüsü (raporlama para birimine).
            $table->char('reporting_currency', 3)->nullable();
            $table->decimal('fx_rate', 19, 8)->nullable();
            $table->decimal('reporting_amount', 19, 4)->nullable();
            $table->boolean('needs_review')->default(false)->index();
            $table->string('review_reason', 120)->nullable();
            $table->string('manual_reference', 120)->nullable();
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['gateway', 'provider_payment_ref']);
            $table->index(['order_id', 'status']);
            $table->index(['customer_id', 'paid_at']);
            $table->index(['status', 'created_at']);
            $table->index(['gateway', 'provider_session_ref']);
        });

        // Salt-ekleme: yalnız işleme durumu sütunları güncellenir. Geçersiz imzalı istekler bu tabloya yazılmaz.
        Schema::create('payment_events', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('gateway', 20);
            $table->string('provider_event_id', 190);
            $table->string('event_type', 80)->index();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 14);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->char('payload_hash', 64);
            $table->json('payload')->nullable();
            $table->timestamp('provider_created_at')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'provider_event_id']);
            $table->index(['status', 'received_at']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('credit_note_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $table->decimal('amount', 19, 4);
            $table->char('currency', 3);
            $table->string('reason', 30);
            $table->string('status', 10)->index();
            $table->string('provider_refund_ref', 190)->nullable();
            $table->boolean('revoke_entitlements')->default(false);
            $table->string('note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['payment_id', 'provider_refund_ref']);
        });

        Schema::create('payment_disputes', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20);
            $table->string('provider_dispute_ref', 190);
            $table->string('status', 16)->index();
            $table->string('reason', 60)->nullable();
            $table->decimal('amount', 19, 4);
            $table->char('currency', 3);
            $table->decimal('fee_amount', 19, 4)->nullable();
            $table->timestamp('evidence_due_at')->nullable()->index();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unique(['gateway', 'provider_dispute_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_disputes');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
    }
};
