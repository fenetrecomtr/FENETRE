<?php

namespace App\Enums\Billing\Concerns;

use Illuminate\Support\Str;

/**
 * Enum etiketini her dildeki `billing.php` çeviri dosyasının `enums.<enum_adi>.<değer>` anahtarından okur.
 * Böylece her enum yalnızca durumlarını bildirir; çeviri tek kaynakta (lang dosyaları) kalır.
 */
trait HasLangLabel
{
    public function getLabel(): string
    {
        // Noktalı değerler (`payment.succeeded`) çeviri anahtarında alt çizgiye çevrilir; nokta iç içe anahtar anlamına gelir.
        return __('billing.enums.'.self::langGroup().'.'.str_replace('.', '_', $this->value));
    }

    /** Enum sınıf adının snake_case karşılığı (`OrderStatus` -> `order_status`). */
    public static function langGroup(): string
    {
        return Str::snake(class_basename(static::class));
    }
}
