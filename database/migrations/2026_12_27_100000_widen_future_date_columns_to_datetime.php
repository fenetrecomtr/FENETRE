<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Gelecekteki bir tarihi tutan sütunlar. MySQL `TIMESTAMP` en çok 2038-01-19 03:14:07 UTC'ye kadar saklar; daha ileri
     * bir bitiş tarihi (uzun lisans, çok yıllık abonelik) katı kipte kayıt hatası verir. `DATETIME` 9999 yılına kadar tutar.
     * Değerler uygulama saat diliminde (UTC) okunup yazıldığından mevcut veri değişmez.
     *
     * @var array<string, array<string, bool>> tablo => [sütun => boş olabilir mi]
     */
    private const COLUMNS = [
        'licenses' => ['expires_at' => true],
        'license_modules' => ['expires_at' => true],
        'coupons' => ['valid_until' => true],
        'orders' => ['period_end' => true],
        'subscriptions' => ['current_period_end' => false, 'next_invoice_at' => true],
    ];

    public function up(): void
    {
        $this->convert(fn (Blueprint $table, string $column, bool $nullable) => $table->dateTime($column)->nullable($nullable)->change());
    }

    public function down(): void
    {
        $this->convert(fn (Blueprint $table, string $column, bool $nullable) => $table->timestamp($column)->nullable($nullable)->change());
    }

    /** Her tablodaki sütunları verilen dönüşümle yeniden tanımlar (dizinler korunur). */
    private function convert(callable $definition): void
    {
        foreach (self::COLUMNS as $name => $columns) {
            Schema::table($name, function (Blueprint $table) use ($columns, $definition): void {
                foreach ($columns as $column => $nullable) {
                    $definition($table, $column, $nullable);
                }
            });
        }
    }
};
