<?php

namespace App\Filament\Resources\Billing\Payments\Actions;

use App\Auth\Permission;
use App\Enums\Billing\RefundReason;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Filament\Resources\Billing\Support\MoneyDisplay;
use App\Models\Billing\Payment;
use App\Services\Billing\Gateways\Exceptions\GatewayRejected;
use App\Services\Billing\Gateways\Exceptions\GatewayUnavailable;
use App\Services\Billing\Gateways\Processing\PaymentSyncService;
use App\Services\Billing\Refunds\AdminRefunds;
use App\Services\Billing\Refunds\RefundRejected;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** Ödeme eylemleri: sağlayıcıdan senkronize et, iade et, incelemeyi kapat. */
final class PaymentActions
{
    /** Sonuçlanmamış ödemenin durumunu sağlayıcıdan okuyup uygular. */
    public static function sync(): Action
    {
        $action = Action::make('syncPayment')
            ->label(__('billing_panel.payments.actions.sync'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (Payment $record): bool => app(PaymentSyncService::class)->canSync($record))
            ->authorize(fn (Payment $record): bool => Gate::allows('sync', $record));

        return CriticalAction::wrap($action, function (array $data, Payment $payment): void {
            abort_unless(Gate::allows('sync', $payment), 403);

            app(PaymentSyncService::class)->sync($payment);

            Notification::make()->success()->title(__('billing_panel.payments.notifications.synced'))->send();
        }, sudo: false, expected: [GatewayRejected::class, GatewayUnavailable::class]);
    }

    /** Ödemeyi (kısmen/tamamen) iade eder: kritik, parola doğrulamalı; kredi notu ve defter servisçe yazılır. */
    public static function refund(): Action
    {
        $action = Action::make('refundPayment')
            ->label(__('billing_panel.payments.actions.refund'))
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->visible(fn (Payment $record): bool => app(AdminRefunds::class)->isRefundable($record))
            ->authorize(fn (Payment $record): bool => Gate::allows('refund', $record))
            ->modalHeading(__('billing_panel.payments.actions.refund'))
            ->modalDescription(fn (Payment $record): string => __('billing_panel.payments.actions.refund_hint', ['remaining' => MoneyDisplay::format(app(AdminRefunds::class)->remaining($record), $record->currency)]))
            ->fillForm(fn (Payment $record): array => ['amount' => app(AdminRefunds::class)->remaining($record), 'reason' => RefundReason::CustomerRequest->value])
            ->schema(fn (): array => [
                TextInput::make('amount')->label(__('billing_panel.fields.amount'))->required()->numeric()->minValue(0.0001)->rule('decimal:0,4'),
                Select::make('reason')->label(__('billing_panel.fields.reason'))->options(RefundReason::class)->required(),
                Toggle::make('revoke_entitlements')->label(__('billing_panel.payments.actions.revoke_entitlements'))->helperText(__('billing_panel.payments.actions.revoke_entitlements_hint')),
                Textarea::make('note')->label(__('billing_panel.fields.notes'))->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Payment $payment): void {
            abort_unless(Gate::allows('refund', $payment), 403);

            $refund = app(AdminRefunds::class)->refund($payment, (string) $data['amount'], $data['reason'], (bool) ($data['revoke_entitlements'] ?? false), $data['note'] ?? null);

            BillingAudit::record($payment, 'payment_refunded_by_admin', ['refund' => $refund->public_id, 'amount' => $refund->amount, 'reason' => $refund->reason->value]);
            Notification::make()->success()->title(__('billing_panel.payments.notifications.refunded'))->send();
        }, expected: [RefundRejected::class]);
    }

    /** İnceleme bayrağını gerekçeyle kapatır (not zorunlu). */
    public static function closeReview(): Action
    {
        $action = Action::make('closeReview')
            ->label(__('billing_panel.payments.actions.close_review'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->visible(fn (Payment $record): bool => $record->needs_review)
            ->authorize(fn (): bool => Gate::allows(Permission::PaymentsUpdate->value))
            ->modalHeading(__('billing_panel.payments.actions.close_review'))
            ->schema([
                Textarea::make('note')->label(__('billing_panel.fields.notes'))->required()->rows(2)->maxLength(250),
            ]);

        return CriticalAction::wrap($action, function (array $data, Payment $payment): void {
            abort_unless(Gate::allows(Permission::PaymentsUpdate->value), 403);

            $payment->forceFill(['needs_review' => false])->save();

            BillingAudit::record($payment, 'payment_review_closed', ['note' => $data['note']]);
            Notification::make()->success()->title(__('billing_panel.payments.notifications.review_closed'))->send();
        }, sudo: false);
    }
}
