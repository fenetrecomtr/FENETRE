<?php

namespace App\Filament\Resources\Billing\Support;

use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Müşteri kayıt sayfasındaki "Faturalama" sekmelerinin ortak tabanı: salt okunur tablo + ilgili kaynağın
 * ayrıntı sayfasına bağlantı. Sekmelerin sıralaması ve keşfi `RelationManagerDiscovery` ile yapılır.
 */
abstract class BillingCustomerTab extends RelationManager
{
    /** Satırın açılacağı faturalama kaynağının ayrıntı adresi. */
    abstract protected static function recordUrl(Model $record): string;

    /** Sekme başlığının çeviri anahtarı (`billing_panel.customer_tab.<anahtar>`). */
    abstract protected static function tabKey(): string;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('billing_panel.customer_tab.'.static::tabKey());
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    /** Satır eylemi: ilgili faturalama kaydını açar. */
    protected function openAction(): Action
    {
        return Action::make('open')
            ->label(__('billing_panel.common.open'))
            ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
            ->iconButton()
            ->url(fn (Model $record): string => static::recordUrl($record));
    }
}
