<?php

namespace App\Filament\Resources\Cms\Forms;

use App\Models\Cms\FormSubmission;
use App\Support\Activity\TransferAudit;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

/** Form kayıtlarını CSV/XLSX olarak dışa aktarır (kişisel veri içerir: yalnız `cms_forms.export` izniyle). */
class FormSubmissionExporter extends Exporter
{
    protected static ?string $model = FormSubmission::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('public_id')->label(__('cms_panel.forms.reference')),
            ExportColumn::make('form_key')->label(__('cms_panel.forms.form'))->state(fn (FormSubmission $record): string => (string) data_get($record->getAttribute('form_key'), 'value')),
            ExportColumn::make('locale')->label(__('cms_panel.fields.language')),
            ExportColumn::make('name')->label(__('cms_panel.forms.name'))->preventFormulaInjection(),
            ExportColumn::make('email')->label(__('cms_panel.forms.email'))->preventFormulaInjection(),
            ExportColumn::make('phone')->label(__('cms_panel.forms.phone'))->preventFormulaInjection(),
            ExportColumn::make('company')->label(__('cms_panel.forms.company'))->preventFormulaInjection(),
            ExportColumn::make('subject')->label(__('cms_panel.forms.subject'))->preventFormulaInjection(),
            ExportColumn::make('message')->label(__('cms_panel.forms.message'))->preventFormulaInjection(),
            ExportColumn::make('status')->label(__('cms_panel.fields.status'))->state(fn (FormSubmission $record): string => (string) data_get($record->getAttribute('status'), 'value')),
            ExportColumn::make('created_at')->label(__('cms_panel.fields.created_at')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        TransferAudit::exported('cms_forms', $export);

        $body = trans_choice('transfers.export_done', $export->successful_rows, ['count' => Number::format($export->successful_rows)]);

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' '.trans_choice('transfers.export_failed', $failed, ['count' => Number::format($failed)]);
        }

        return $body;
    }
}
