<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lisans tablolarını faturalamaya bağlar: yetkinin kaynağı (elle/satın alma/deneme) ve hangi abonelik kalemi ya da
     * sipariş kaleminin yetkiyi doğurduğu. Bağlar boşaltılabilir (`nullOnDelete`); yetki çözümleme davranışı değişmez.
     */
    public function up(): void
    {
        Schema::table('licenses', function (Blueprint $table): void {
            $table->string('source', 12)->default('manual')->after('status_reason')->index();
        });

        Schema::table('license_modules', function (Blueprint $table): void {
            $table->string('source', 12)->default('manual')->after('reason')->index();
            $table->foreignId('subscription_item_id')->nullable()->after('source')->constrained('subscription_items')->nullOnDelete();
            $table->foreignId('order_item_id')->nullable()->after('subscription_item_id')->constrained('order_items')->nullOnDelete();
        });

        Schema::table('license_module_requests', function (Blueprint $table): void {
            $table->foreignId('order_id')->nullable()->after('module_id')->constrained('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('license_module_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('order_id');
        });

        Schema::table('license_modules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('order_item_id');
            $table->dropConstrainedForeignId('subscription_item_id');
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });

        Schema::table('licenses', function (Blueprint $table): void {
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
