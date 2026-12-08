<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Müşteri kişisine "fatura/ödeme iletilerini al" bayrağı: ödeme ve abonelik (billing) bildirimleri müşterinin kendi
 * adresine ek olarak bu bayrağı taşıyan kişilere de gider (muhasebe/finans sorumlusu). Varsayılan kapalıdır.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_contacts', function (Blueprint $table): void {
            $table->boolean('receives_billing')->default(false)->after('is_primary');
        });
    }

    public function down(): void
    {
        Schema::table('customer_contacts', function (Blueprint $table): void {
            $table->dropColumn('receives_billing');
        });
    }
};
