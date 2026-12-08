<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Katalog satılabilirliği: plan ve modül ödeme sayfasında yalnız `is_purchasable` iken görünür/satın alınır
     * (kurumsal "teklif iste" planlar kapalı kalır); deneme süresi gün olarak tutulur (0 = deneme yok).
     * Fiyat ve dönem satırları mevcut `plan_prices` / `module_prices` tablolarındadır; vergi sipariş anında hesaplanır.
     */
    public function up(): void
    {
        foreach (['plans', 'modules'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unsignedSmallInteger('trial_days')->default(0)->after('is_active');
                $table->boolean('is_purchasable')->default(false)->index()->after('trial_days');
            });
        }
    }

    public function down(): void
    {
        foreach (['plans', 'modules'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropIndex(['is_purchasable']);
                $table->dropColumn(['trial_days', 'is_purchasable']);
            });
        }
    }
};
