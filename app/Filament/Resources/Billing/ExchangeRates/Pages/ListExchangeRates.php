<?php

namespace App\Filament\Resources\Billing\ExchangeRates\Pages;

use App\Auth\Permission;
use App\Enums\Currency;
use App\Filament\Resources\Billing\ExchangeRates\ExchangeRateResource;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Models\Billing\ExchangeRate;
use App\Services\Billing\ExchangeRates\ExchangeRateService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ListExchangeRates extends ListRecords
{
    protected static string $resource = ExchangeRateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recordRate')
                ->label(__('billing_panel.rates.actions.record'))
                ->icon(Heroicon::OutlinedPlus)
                ->authorize(fn (): bool => Gate::allows(Permission::SettingsBillingManage->value))
                ->modalHeading(__('billing_panel.rates.actions.record'))
                ->modalDescription(__('billing_panel.rates.actions.record_hint'))
                ->schema([
                    Select::make('base_currency')->label(__('billing_panel.rates.base'))->options(Currency::class)->required(),
                    Select::make('quote_currency')->label(__('billing_panel.rates.quote'))->options(Currency::class)->required()->different('base_currency'),
                    TextInput::make('rate')->label(__('billing_panel.rates.rate'))->required()->numeric()->minValue(0.00000001)->rule('decimal:0,8'),
                    DatePicker::make('rate_date')->label(__('billing_panel.rates.date'))->required()->default(now())->maxDate(now()),
                ])
                ->action(function (array $data): void {
                    abort_unless(Gate::allows(Permission::SettingsBillingManage->value), 403);

                    $date = now()->parse($data['rate_date']);
                    $base = $data['base_currency']->value;
                    $quote = $data['quote_currency']->value;
                    $created = app(ExchangeRateService::class)->recordManual($base, $quote, (string) $data['rate'], $date);

                    if (! $created) {
                        Notification::make()->warning()->title(__('billing_panel.rates.notifications.exists'))->send();

                        return;
                    }

                    $row = ExchangeRate::query()
                        ->where('base_currency', $base)->where('quote_currency', $quote)->whereDate('rate_date', $date)
                        ->firstOrFail();

                    BillingAudit::record($row, 'exchange_rate_recorded', ['pair' => $base.'/'.$quote, 'rate' => (string) $data['rate']]);
                    Notification::make()->success()->title(__('billing_panel.rates.notifications.recorded'))->send();
                }),
        ];
    }
}
