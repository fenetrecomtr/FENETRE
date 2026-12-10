<?php

namespace App\Filament\Imports;

use App\Enums\CustomerType;
use App\Filament\Resources\Customers\Schemas\CustomerForm;
use App\Models\Customer;
use App\Support\Activity\TransferAudit;
use App\Support\Countries;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Validation\Rule;

/** Müşterileri CSV'den içe aktarır; e-posta eşleşirse mevcut kaydı günceller. */
class CustomerImporter extends Importer
{
    protected static ?string $model = Customer::class;

    /** Hücre `=`, `+`, `-`, `@` ile başlıyorsa tablo programında formül çalışmasın. */
    protected static bool $shouldPreventFormulaInjection = true;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->label(__('customers.fields.name'))
                ->requiredMapping()
                ->rules(['required', 'max:150']),
            ImportColumn::make('type')
                ->label(__('customers.fields.type'))
                ->castStateUsing(fn (?string $state): string => filled($state) ? $state : CustomerType::Individual->value)
                ->rules(['in:'.implode(',', array_column(CustomerType::cases(), 'value'))]),
            ImportColumn::make('email')
                ->label(__('customers.fields.email'))
                ->rules(['nullable', 'email', 'max:255']),
            ImportColumn::make('phone')
                ->label(__('customers.fields.phone'))
                ->rules(['nullable', 'max:30', 'regex:'.CustomerForm::PHONE_PATTERN]),
            ImportColumn::make('country_code')
                ->label(__('customers.fields.country'))
                ->castStateUsing(fn (?string $state): ?string => filled($state) ? strtoupper(trim($state)) : null)
                ->rules(['nullable', 'size:2', Rule::in(array_keys(Countries::options(config('locales.default'))))]),
            ImportColumn::make('city')
                ->label(__('customers.fields.city'))
                ->rules(['nullable', 'max:100']),
        ];
    }

    public function resolveRecord(): Customer
    {
        $customer = filled($this->data['email'] ?? null)
            ? Customer::withTrashed()->firstOrNew(['email' => $this->data['email']])
            : new Customer;

        // Silinmiş müşteri sessizce yeniden yaratılmaz ya da canlandırılmaz; satır gerekçeyle reddedilir.
        if ($customer->trashed()) {
            throw new RowImportFailedException(__('transfers.import_trashed_customer'));
        }

        $customer->locale ??= config('locales.default');
        $customer->type ??= CustomerType::Individual;

        return $customer;
    }

    /** Satır kaydı, müşteri etkinlik günlüğünde içe aktaran kullanıcıya atfedilir (kuyruk işinde oturum yoktur). */
    public function saveRecord(): void
    {
        TransferAudit::asCauser($this->import, fn () => parent::saveRecord());
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        // Filament bu yöntemi iş tamamlandığında bir kez çağırır; denetim kaydı için tek güvenilir kanca budur.
        TransferAudit::imported('customers', $import);

        $body = trans_choice('transfers.import_done', $import->successful_rows, ['count' => Number::format($import->successful_rows)]);

        if ($failed = $import->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.import_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
