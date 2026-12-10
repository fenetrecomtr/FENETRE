<?php

namespace App\Filament\Resources\Billing\WebhookEvents\Pages;

use App\Enums\Billing\PaymentEventStatus;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Filament\Resources\Billing\WebhookEvents\PaymentEventResource;
use App\Models\Billing\PaymentEvent;
use App\Services\Billing\Gateways\Processing\PaymentEventProcessor;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Throwable;

class ViewPaymentEvent extends ViewRecord
{
    protected static string $resource = PaymentEventResource::class;

    protected function getHeaderActions(): array
    {
        $reprocess = Action::make('reprocess')
            ->label(__('billing_panel.events.actions.reprocess'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->visible(fn (PaymentEvent $record): bool => in_array($record->status, [PaymentEventStatus::Failed, PaymentEventStatus::Received, PaymentEventStatus::NeedsReview], true))
            ->authorize(fn (PaymentEvent $record): bool => Gate::allows('reprocess', $record))
            ->modalHeading(__('billing_panel.events.actions.reprocess'))
            ->modalDescription(__('billing_panel.events.actions.reprocess_hint'))
            ->schema(fn (): array => CriticalAction::sudoFields());

        return [
            CriticalAction::wrap($reprocess, function (array $data, PaymentEvent $event): void {
                abort_unless(Gate::allows('reprocess', $event), 403);

                // Başarısız yeniden işleme de denetim izinde kalır; hata yeniden fırlatılır (olay durumu işlemcide korunur).
                try {
                    $status = app(PaymentEventProcessor::class)->reprocess($event);
                } catch (Throwable $exception) {
                    BillingAudit::record($event, 'payment_event_reprocess_failed', ['error' => $exception::class]);

                    throw $exception;
                }

                BillingAudit::record($event, 'payment_event_reprocessed', ['result' => $status->value]);
                Notification::make()->success()->title(__('billing_panel.events.notifications.reprocessed', ['status' => $status->getLabel()]))->send();
            }),
        ];
    }
}
