<?php

namespace App\Filament\Resources\Billing\Disputes\Pages;

use App\Filament\Resources\Billing\Disputes\PaymentDisputeResource;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Models\Billing\PaymentDispute;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

class ViewPaymentDispute extends ViewRecord
{
    protected static string $resource = PaymentDisputeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('editNote')
                ->label(__('billing_panel.disputes.actions.note'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->authorize(fn (PaymentDispute $record): bool => Gate::allows('update', $record))
                ->fillForm(fn (PaymentDispute $record): array => ['note' => $record->note])
                ->schema([
                    Textarea::make('note')->label(__('billing_panel.fields.notes'))->required()->rows(4)->maxLength(2000),
                ])
                ->action(function (array $data, PaymentDispute $record): void {
                    abort_unless(Gate::allows('update', $record), 403);

                    $record->forceFill(['note' => $data['note']])->save();

                    BillingAudit::record($record, 'dispute_note_updated');
                    Notification::make()->success()->title(__('billing_panel.disputes.notifications.note_saved'))->send();
                }),
        ];
    }
}
