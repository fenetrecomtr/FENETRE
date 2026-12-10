<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sipariş ve abonelik tablolarının lisans bağlantıları yalnız indeksli birer sayıydı (ilk migration'lardaki
     * "yabancı anahtar sonradan eklenir" notu hiç uygulanmadı). Bağlar boşaltılabilir (`nullOnDelete`): lisans ya da
     * modül talebi kalkarsa sipariş/abonelik kaydı korunur, yalnız bağ boşalır; bu, lisans tarafındaki diğer
     * faturalama bağlarıyla (`add_billing_links_to_license_tables`) aynı kuraldır.
     *
     * Yetim bağlar (karşılığı olmayan kimlikler) kısıt eklenmeden önce boşaltılır. `subscription_items.license_module_id`
     * hiçbir kodda okunup yazılmadı (bağ ters yönde, `license_modules.subscription_item_id` ile kurulur); ölü sütun kaldırılır.
     */
    public function up(): void
    {
        $this->clearOrphans('orders', 'license_id', 'licenses');
        $this->clearOrphans('orders', 'module_request_id', 'license_module_requests');
        $this->clearOrphans('subscriptions', 'license_id', 'licenses');

        Schema::table('orders', function (Blueprint $table) {
            $table->foreign('license_id')->references('id')->on('licenses')->nullOnDelete();
            $table->foreign('module_request_id')->references('id')->on('license_module_requests')->nullOnDelete();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreign('license_id')->references('id')->on('licenses')->nullOnDelete();
        });

        if (Schema::hasColumn('subscription_items', 'license_module_id')) {
            Schema::table('subscription_items', function (Blueprint $table) {
                $table->dropIndex(['license_module_id']);
                $table->dropColumn('license_module_id');
            });
        }
    }

    public function down(): void
    {
        Schema::table('subscription_items', function (Blueprint $table) {
            $table->unsignedBigInteger('license_module_id')->nullable()->after('removal_reason')->index();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropForeign(['license_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['module_request_id']);
            $table->dropForeign(['license_id']);
        });
    }

    /** Karşılığı olmayan bağ kimliklerini boşaltır; kısıt eklenebilsin diye. */
    private function clearOrphans(string $table, string $column, string $target): void
    {
        DB::table($table)
            ->whereNotNull($column)
            ->whereNotIn($column, DB::table($target)->select('id'))
            ->update([$column => null]);
    }
};
