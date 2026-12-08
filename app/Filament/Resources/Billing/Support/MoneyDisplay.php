<?php

namespace App\Filament\Resources\Billing\Support;

use App\Enums\Currency;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * Faturalama ekranlarında tutar gösterimi. Tutar ondalık metin olarak okunur ve yalnızca sunum anında arayüz diline
 * göre biçimlenir; hiçbir hesap yapılmaz (float yok). Sütun, kaydın kendi para birimi alanından beslenir.
 */
final class MoneyDisplay
{
    /** Tutarı para biriminin yerel biçimine çevirir (örn. `1.234,50 ₺`). */
    public static function format(string $amount, Currency|string $currency): string
    {
        $code = $currency instanceof Currency ? $currency->value : $currency;

        return (new Money($amount, $code))->format(app()->getLocale());
    }

    /** Liste sütunu; sıralama ham tutar sütunu üzerinden yapılır. */
    public static function column(string $attribute, string $label, string $currencyAttribute = 'currency'): TextColumn
    {
        return TextColumn::make($attribute)
            ->label($label)
            ->sortable()
            ->alignEnd()
            ->state(fn (Model $record): ?string => self::stateOf($record, $attribute, $currencyAttribute));
    }

    /** Ayrıntı sayfası girdisi. */
    public static function entry(string $attribute, string $label, string $currencyAttribute = 'currency'): TextEntry
    {
        return TextEntry::make($attribute)
            ->label($label)
            ->state(fn (Model $record): ?string => self::stateOf($record, $attribute, $currencyAttribute));
    }

    private static function stateOf(Model $record, string $attribute, string $currencyAttribute): ?string
    {
        $amount = $record->getAttribute($attribute);
        $currency = $record->getAttribute($currencyAttribute);

        return $amount === null || $currency === null ? null : self::format((string) $amount, $currency);
    }
}
