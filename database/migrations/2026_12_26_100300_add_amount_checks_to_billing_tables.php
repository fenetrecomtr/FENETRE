<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Siparişler, faturalar ve defter kayıtlarındaki "negatif tutar olmaz" kuralı (CHECK) ödeme, iade, itiraz ve
     * fiyat/kupon tutarlarına da genişletilir: hatalı bir yazım yolu bile eksi tutar saklayamaz.
     * Tablo adı şema dilbilgisinden sarılır (literal ad yok); kısıt adı tablo adından türer.
     * Her satır: tablo => kontrol edilen tutar sütunları.
     */
    private const AMOUNT_COLUMNS = [
        'payments' => ['amount', 'fee_amount', 'reporting_amount'],
        'refunds' => ['amount'],
        'payment_disputes' => ['amount', 'fee_amount'],
        'plan_prices' => ['amount'],
        'module_prices' => ['amount'],
        'coupon_amounts' => ['amount_off'],
    ];

    public function up(): void
    {
        $grammar = Schema::getConnection()->getSchemaGrammar();

        foreach (self::AMOUNT_COLUMNS as $table => $columns) {
            $rule = collect($columns)->map(fn (string $column): string => "({$column} IS NULL OR {$column} >= 0)")->implode(' AND ');

            DB::statement('ALTER TABLE '.$grammar->wrapTable($table)." ADD CONSTRAINT {$table}_amounts_not_negative CHECK ({$rule})");
        }
    }

    public function down(): void
    {
        $grammar = Schema::getConnection()->getSchemaGrammar();

        foreach (array_keys(self::AMOUNT_COLUMNS) as $table) {
            DB::statement('ALTER TABLE '.$grammar->wrapTable($table)." DROP CHECK {$table}_amounts_not_negative");
        }
    }
};
