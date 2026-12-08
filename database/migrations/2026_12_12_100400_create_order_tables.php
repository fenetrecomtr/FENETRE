<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Siparişler, kalemleri ve kupon kullanım kayıtları. */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('number', 30)->nullable()->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            // Lisans veri katmanına ait bağlantılar: yabancı anahtarlar lisans bağlantı migration'ıyla eklenir.
            $table->unsignedBigInteger('license_id')->nullable()->index();
            $table->foreignId('subscription_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('module_request_id')->nullable()->index();
            $table->string('type', 20);
            $table->string('status', 20)->index();
            $table->string('source', 16);
            $table->char('currency', 3);
            $table->decimal('subtotal', 19, 4)->default(0);
            $table->decimal('discount_total', 19, 4)->default(0);
            $table->decimal('tax_total', 19, 4)->default(0);
            $table->decimal('total', 19, 4)->default(0);
            $table->foreignId('coupon_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tax_treatment', 24)->nullable();
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->string('tax_note_key', 60)->nullable();
            // Fatura bilgisi anlık görüntüsü: profil sonradan değişse sipariş değişmez.
            $table->string('bill_name', 200)->nullable();
            $table->string('bill_tax_office', 100)->nullable();
            $table->string('bill_tax_id_type', 12)->nullable();
            $table->string('bill_tax_id', 40)->nullable();
            $table->char('bill_country', 2)->nullable();
            $table->string('bill_city', 100)->nullable();
            $table->string('bill_postal_code', 20)->nullable();
            $table->text('bill_address')->nullable();
            $table->string('bill_email')->nullable();
            $table->string('locale', 5);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('placed_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->char('access_token_hash', 64)->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['customer_id', 'status']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('kind', 10);
            $table->foreignId('plan_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('module_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->string('billing_period', 20);
            $table->unsignedTinyInteger('quantity')->default(1);
            $table->decimal('unit_amount', 19, 4);
            $table->decimal('discount_amount', 19, 4)->default(0);
            $table->decimal('net_amount', 19, 4);
            $table->decimal('tax_rate', 7, 4)->default(0);
            $table->decimal('tax_amount', 19, 4)->default(0);
            $table->decimal('total', 19, 4);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->unsignedSmallInteger('proration_days')->nullable();
            $table->unsignedSmallInteger('proration_total_days')->nullable();
            $table->timestamp('fulfilled_at')->nullable();
            $table->foreignId('subscription_item_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Kalemin eklendiği sipariş satırı: abonelik tabloları siparişlerden önce oluştuğu için sütun burada eklenir.
        Schema::table('subscription_items', function (Blueprint $table) {
            $table->foreignId('order_item_id')->nullable()->after('license_module_id')->constrained('order_items')->nullOnDelete();
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->char('currency', 3);
            $table->decimal('discount_amount', 19, 4);
            $table->timestamp('redeemed_at');
            // İptal/süre aşımında kullanım hakkı geri verilir: satır silinmez, serbest bırakıldığı an yazılır.
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->unique(['coupon_id', 'order_id']);
            $table->index(['coupon_id', 'customer_id']);
        });

        $orders = Schema::getConnection()->getSchemaGrammar()->wrapTable('orders');
        DB::statement("ALTER TABLE {$orders} ADD CONSTRAINT orders_amounts_not_negative CHECK (subtotal >= 0 AND discount_total >= 0 AND tax_total >= 0 AND total >= 0)");
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_redemptions');

        Schema::table('subscription_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('order_item_id');
        });

        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
