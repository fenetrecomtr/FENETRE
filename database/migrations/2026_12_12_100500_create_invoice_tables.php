<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Faturalar/kredi notları ve satırları. Kesilmiş belge değişmez; hata düzeltme kredi notuyla yapılır. */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            // Numara yalnız kesim anında atanır; taslakta NULL.
            $table->string('number', 30)->nullable()->unique();
            $table->string('series', 12);
            $table->string('status', 10)->index();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('original_invoice_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $table->char('currency', 3);
            $table->decimal('subtotal', 19, 4)->default(0);
            $table->decimal('discount_total', 19, 4)->default(0);
            $table->decimal('tax_total', 19, 4)->default(0);
            $table->decimal('total', 19, 4)->default(0);
            $table->string('tax_treatment', 24)->nullable();
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->string('tax_note_key', 60)->nullable();
            $table->string('bill_name', 200)->nullable();
            $table->string('bill_tax_office', 100)->nullable();
            $table->string('bill_tax_id_type', 12)->nullable();
            $table->string('bill_tax_id', 40)->nullable();
            $table->char('bill_country', 2)->nullable();
            $table->string('bill_city', 100)->nullable();
            $table->string('bill_postal_code', 20)->nullable();
            $table->text('bill_address')->nullable();
            $table->string('bill_email')->nullable();
            $table->string('seller_name', 200)->nullable();
            $table->string('seller_tax_office', 100)->nullable();
            $table->string('seller_tax_id', 40)->nullable();
            $table->text('seller_address')->nullable();
            $table->string('seller_email')->nullable();
            $table->string('seller_phone', 40)->nullable();
            $table->string('locale', 5);
            $table->string('legal_kind', 24);
            $table->string('e_document_status', 16)->default('pending');
            $table->string('e_document_no', 40)->nullable();
            $table->string('e_document_uuid', 64)->nullable();
            $table->timestamp('e_document_linked_at')->nullable();
            $table->foreignId('e_document_linked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable()->index();
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason')->nullable();
            // Dosya adı numaradan türer (rastgele hash değil); PDF üretimi ayrı iş.
            $table->string('pdf_path')->nullable();
            $table->char('pdf_sha256', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['customer_id', 'status']);
            $table->index(['original_invoice_id']);
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description');
            $table->string('billing_period', 20)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->decimal('unit_amount', 19, 4);
            $table->decimal('discount_amount', 19, 4)->default(0);
            $table->decimal('net_amount', 19, 4);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->decimal('tax_amount', 19, 4)->default(0);
            $table->decimal('total', 19, 4);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $invoices = Schema::getConnection()->getSchemaGrammar()->wrapTable('invoices');
        DB::statement("ALTER TABLE {$invoices} ADD CONSTRAINT invoices_amounts_not_negative CHECK (subtotal >= 0 AND discount_total >= 0 AND tax_total >= 0 AND total >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
    }
};
