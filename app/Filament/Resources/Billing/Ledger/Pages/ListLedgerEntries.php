<?php

namespace App\Filament\Resources\Billing\Ledger\Pages;

use App\Auth\Permission;
use App\Contracts\Billing\MoneyCalculator;
use App\Enums\Billing\LedgerAccount;
use App\Enums\Billing\LedgerDirection;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Exports\LedgerEntryExporter;
use App\Filament\Resources\Billing\Ledger\LedgerEntryResource;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Filament\Support\PanelUser;
use App\Models\Billing\LedgerEntry;
use App\Models\Customer;
use App\Services\Billing\Ledger\LedgerService;
use App\Support\Security\SudoMode;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

class ListLedgerEntries extends ListRecords
{
    protected static string $resource = LedgerEntryResource::class;

    /** Üst bant: para birimi başına toplam alacak bakiyesi (borç - alacak); defter kayıtlarının toplamıdır. */
    public function getSubheading(): string|Htmlable|null
    {
        $money = app(MoneyCalculator::class);

        $balances = LedgerEntry::query()
            ->where('account', LedgerAccount::Receivable->value)
            ->select('currency', 'direction', DB::raw('SUM(amount) as total'))
            ->groupBy('currency', 'direction')
            ->get()
            ->groupBy(fn (LedgerEntry $row): string => $row->getRawOriginal('currency'));

        if ($balances->isEmpty()) {
            return __('billing_panel.ledger.empty');
        }

        $parts = $balances->map(function ($rows, string $currency) use ($money): string {
            $totals = $rows->mapWithKeys(fn ($row): array => [$row->getRawOriginal('direction') => $row->total])->all();
            $debit = (string) ($totals[LedgerDirection::Debit->value] ?? '0');
            $credit = (string) ($totals[LedgerDirection::Credit->value] ?? '0');

            return MoneyDisplay::format($money->subtract($debit, $credit), $currency);
        });

        return __('billing_panel.ledger.receivable_total', ['amounts' => $parts->implode(' · ')]);
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()->exporter(LedgerEntryExporter::class)->formats([ExportFormat::Csv])->authorize(Permission::LedgerExport),
            $this->adjustAction(),
        ];
    }

    /** Elle düzeltme girdisi: yeni defter satırı yazar (yalnız Sahip; parola doğrulaması ve zorunlu açıklama). */
    private function adjustAction(): Action
    {
        $action = Action::make('adjustLedger')
            ->label(__('billing_panel.ledger.actions.adjust'))
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('warning')
            ->authorize(fn (): bool => Gate::allows('adjust', LedgerEntry::class))
            ->modalHeading(__('billing_panel.ledger.actions.adjust'))
            ->modalDescription(__('billing_panel.ledger.actions.adjust_hint'))
            ->schema(fn (): array => [
                Select::make('customer_id')->label(__('billing_panel.fields.customer'))->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(25)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name),
                Select::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class)->required(),
                Select::make('account')->label(__('billing_panel.fields.account'))->options(LedgerAccount::class)->required()->default(LedgerAccount::Receivable->value),
                Select::make('direction')->label(__('billing_panel.fields.direction'))->options(LedgerDirection::class)->required(),
                TextInput::make('amount')->label(__('billing_panel.fields.amount'))->required()->numeric()->minValue(0.0001)->maxValue(999999999999999)->rule('decimal:0,4'),
                Textarea::make('memo')->label(__('billing_panel.fields.memo'))->required()->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        // Kayıt dışı eylem (liste başlığı): sarmalayıcı kayıt gerektirdiği için doğrudan yazılır.
        return $action->action(function (array $data, Action $self): void {
            abort_unless(Gate::allows('adjust', LedgerEntry::class), 403);

            if (! SudoMode::verify($data)) {
                $self->halt();

                return;
            }

            try {
                $entry = app(LedgerService::class)->adjust(
                    Customer::query()->findOrFail((int) $data['customer_id']),
                    $data['currency']->value,
                    $data['account'],
                    $data['direction'],
                    (string) $data['amount'],
                    $data['memo'],
                    PanelUser::id(),
                );
            } catch (InvalidArgumentException $exception) {
                Notification::make()->danger()->title(__('billing_panel.common.action_failed'))->body($exception->getMessage())->send();
                $self->halt();

                return;
            }

            if ($entry !== null) {
                BillingAudit::record($entry, 'ledger_adjusted', ['customer' => $data['customer_id'], 'amount' => $data['amount'], 'direction' => $data['direction']->value, 'memo' => $data['memo']]);
            }

            Notification::make()->success()->title(__('billing_panel.ledger.notifications.adjusted'))->send();
        });
    }
}
