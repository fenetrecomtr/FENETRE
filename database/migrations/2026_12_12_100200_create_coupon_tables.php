<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Kuponlar, para birimi başına sabit indirim tutarları ve hedefler (kullanım kayıtları siparişlerden sonra gelir). */
    public function up(): void
    {
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->ulid('public_id')->unique();
            $table->string('code', 40)->unique();
            $table->string('name', 150);
            $table->string('type', 10);
            $table->decimal('percent_off', 5, 2)->nullable();
            $table->string('duration', 10);
            $table->unsignedSmallInteger('duration_cycles')->nullable();
            $table->string('applies_to', 10);
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedSmallInteger('max_per_customer')->default(1);
            $table->boolean('first_order_only')->default(false);
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
        });

        $coupons = Schema::getConnection()->getSchemaGrammar()->wrapTable('coupons');
        DB::statement("ALTER TABLE {$coupons} ADD CONSTRAINT coupons_percent_off_range CHECK (percent_off IS NULL OR (percent_off > 0 AND percent_off <= 100))");

        Schema::create('coupon_amounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->decimal('amount_off', 19, 4);
            $table->timestamps();
            $table->unique(['coupon_id', 'currency']);
        });

        Schema::create('coupon_targets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->cascadeOnDelete();
            $table->string('target_type', 10);
            $table->unsignedBigInteger('target_id');
            $table->timestamps();
            $table->unique(['coupon_id', 'target_type', 'target_id']);
            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coupon_targets');
        Schema::dropIfExists('coupon_amounts');
        Schema::dropIfExists('coupons');
    }
};
