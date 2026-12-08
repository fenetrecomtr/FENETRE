<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\Billing\Invoice;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fatura: fatura numarası ve fatura adı/e-postasıyla bulunur. */
final class InvoiceDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::Invoice;
    }

    public function model(): string
    {
        return Invoice::class;
    }

    public function query(): Builder
    {
        return Invoice::query()->with('customer:id,name');
    }

    public function watchedAttributes(): array
    {
        return ['number', 'total', 'currency', 'bill_name', 'bill_email', 'customer_id'];
    }

    /** @param  Invoice  $record */
    public function build(Model $record): array
    {
        return [new SearchDocumentData(
            type: SearchEntityType::Invoice,
            publicId: $record->public_id,
            title: (string) $record->number,
            subtitle: $this->text(implode(' · ', array_filter([$record->customer?->name, $record->total.' '.$record->currency->value]))),
            keywords: [$record->number, $record->customer?->name, $record->bill_name, $record->bill_email],
            requiredPermission: Permission::InvoicesView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
