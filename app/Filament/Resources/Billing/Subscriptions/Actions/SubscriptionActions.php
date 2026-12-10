<?php

namespace App\Filament\Resources\Billing\Subscriptions\Actions;

use App\Enums\Billing\CancelReason;
use App\Enums\Billing\ItemKind;
use App\Enums\Billing\ItemStatus;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Subscriptions\SubscriptionResource;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Models\Billing\Subscription;
use App\Models\Billing\SubscriptionItem;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Fulfillment\EntitlementSync;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Subscriptions\SubscriptionChangeRejected;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Billing\Subscriptions\TrialRejected;
use App\Services\Billing\Subscriptions\TrialService;
use App\Services\Billing\Tax\TaxBlocked;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;

/** Abonelik eylemleri; iş kuralları `SubscriptionService` ve `EntitlementSync` içindedir. */
final class SubscriptionActions
{
    /** Abonelik değişikliği reddi türleri (bildirim olarak gösterilir). */
    private const EXPECTED = [SubscriptionChangeRejected::class, PriceUnavailable::class, TaxBlocked::class, CouponRejected::class];

    /**
     * Yönetici adına ücretsiz deneme başlatır (ödeme/fatura yok; lisans deneme bitişine dek geçerli). Aynı müşteri,
     * vergi numarası ya da fatura e-postası ikinci deneme alamaz; kural `TrialService` içindedir.
     */
    public static function startTrial(): Action
    {
        $action = Action::make('startTrial')
            ->label(__('billing_panel.subscriptions.actions.start_trial'))
            ->icon(Heroicon::OutlinedSparkles)
            ->authorize(fn (): bool => Gate::allows('create', Subscription::class))
            ->modalHeading(__('billing_panel.subscriptions.actions.start_trial'))
            ->modalDescription(__('billing_panel.subscriptions.actions.start_trial_hint'))
            ->schema([
                Select::make('customer_id')
                    ->label(__('billing_panel.fields.customer'))
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(25)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name),
                Select::make('plan_id')
                    ->label(__('billing_panel.fields.plan'))
                    ->required()
                    ->options(fn (): array => Plan::query()->where('is_active', true)->where('trial_days', '>', 0)->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all()),
                Select::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class)->required()->default(Currency::TRY->value),
                Select::make('billing_period')->label(__('billing_panel.fields.period'))->options(BillingPeriod::class)->required()->default(BillingPeriod::Monthly->value),
            ]);

        return $action->action(function (array $data, Action $self): void {
            abort_unless(Gate::allows('create', Subscription::class), 403);

            try {
                $subscription = app(TrialService::class)->start(
                    Customer::query()->findOrFail((int) $data['customer_id']),
                    Plan::query()->findOrFail((int) $data['plan_id']),
                    $data['currency'] instanceof Currency ? $data['currency']->value : (string) $data['currency'],
                    $data['billing_period'] instanceof BillingPeriod ? $data['billing_period'] : BillingPeriod::from((string) $data['billing_period']),
                );
            } catch (TrialRejected $exception) {
                Notification::make()->danger()->title(__('billing_panel.common.action_failed'))->body($exception->getMessage())->send();
                $self->halt();

                return;
            }

            BillingAudit::record($subscription, 'subscription_trial_started_by_admin', ['plan' => $data['plan_id']]);
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.trial_started'))
                ->actions([Action::make('open')->label(__('billing_panel.common.open'))->url(SubscriptionResource::getUrl('view', ['record' => $subscription]))])
                ->send();
        });
    }

    /** İptal: dönem sonunda ya da hemen (kritik, parola doğrulamalı). */
    public static function cancel(): Action
    {
        $action = Action::make('cancelSubscription')
            ->label(__('billing_panel.subscriptions.actions.cancel'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Subscription $record): bool => $record->status->isLive() && ! ($record->cancel_at_period_end))
            ->authorize(fn (Subscription $record): bool => Gate::allows('cancel', $record))
            ->modalHeading(__('billing_panel.subscriptions.actions.cancel'))
            ->schema(fn (): array => [
                Radio::make('timing')->label(__('billing_panel.subscriptions.actions.timing'))->required()->default('period_end')
                    ->options(['period_end' => __('billing_panel.subscriptions.actions.at_period_end'), 'now' => __('billing_panel.subscriptions.actions.now')]),
                Select::make('reason')->label(__('billing_panel.fields.reason'))->options(CancelReason::class)->default(CancelReason::Admin->value)->required(),
                Textarea::make('note')->label(__('billing_panel.fields.notes'))->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('cancel', $subscription), 403);

            app(SubscriptionService::class)->cancel($subscription, $data['reason'], $data['timing'] === 'period_end', $data['note'] ?? null);

            BillingAudit::record($subscription, 'subscription_cancelled_by_admin', ['timing' => $data['timing'], 'reason' => $data['reason']->value]);
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.cancelled'))->send();
        }, expected: self::EXPECTED);
    }

    /** Dönem sonu iptalinden vazgeçer. */
    public static function resume(): Action
    {
        $action = Action::make('resumeSubscription')
            ->label(__('billing_panel.subscriptions.actions.resume'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->requiresConfirmation()
            ->visible(fn (Subscription $record): bool => $record->cancel_at_period_end && $record->status->isLive())
            ->authorize(fn (Subscription $record): bool => Gate::allows('update', $record));

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('update', $subscription), 403);

            app(SubscriptionService::class)->resume($subscription);

            BillingAudit::record($subscription, 'subscription_resumed_by_admin');
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.resumed'))->send();
        }, sudo: false, expected: self::EXPECTED);
    }

    /** İkram dönem uzatması: dönem sonunu ileri alır, yetkileri yeniden yazar (kritik, gerekçeli). */
    public static function extend(): Action
    {
        $action = Action::make('extendSubscription')
            ->label(__('billing_panel.subscriptions.actions.extend'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->visible(fn (Subscription $record): bool => $record->status->isLive())
            ->authorize(fn (Subscription $record): bool => Gate::allows('adjust', $record))
            ->modalHeading(__('billing_panel.subscriptions.actions.extend'))
            ->modalDescription(__('billing_panel.subscriptions.actions.extend_hint'))
            ->schema(fn (): array => [
                TextInput::make('days')->label(__('billing_panel.subscriptions.actions.days'))->required()->integer()->minValue(1)->maxValue(366)->default(7),
                Textarea::make('reason')->label(__('billing_panel.fields.reason'))->required()->rows(2)->maxLength(250),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('adjust', $subscription), 403);

            app(SubscriptionService::class)->extendPeriod($subscription, (int) $data['days']);

            BillingAudit::record($subscription, 'subscription_period_extended', ['days' => (int) $data['days'], 'reason' => $data['reason']]);
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.extended'))->send();
        }, expected: self::EXPECTED);
    }

    /** Dönem ortasında modül ekler: orantılı bedelli sipariş açılır, ödeme alınınca karşılanır. */
    public static function addModule(): Action
    {
        $action = Action::make('addModule')
            ->label(__('billing_panel.subscriptions.actions.add_module'))
            ->icon(Heroicon::OutlinedPuzzlePiece)
            ->visible(fn (Subscription $record): bool => $record->status->isLive())
            ->authorize(fn (Subscription $record): bool => Gate::allows('update', $record))
            ->modalHeading(__('billing_panel.subscriptions.actions.add_module'))
            ->schema([
                Select::make('module_id')->label(__('billing_panel.fields.module'))->required()
                    ->options(fn (): array => Module::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all()),
                TextInput::make('coupon_code')->label(__('billing_panel.fields.coupon_code'))->maxLength(40)->extraInputAttributes(['class' => 'font-mono']),
            ]);

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('update', $subscription), 403);

            $order = app(SubscriptionService::class)->placeAddModuleOrder(
                $subscription,
                Module::query()->findOrFail((int) $data['module_id']),
                filled($data['coupon_code'] ?? null) ? strtoupper(trim($data['coupon_code'])) : null,
            );

            BillingAudit::record($subscription, 'subscription_module_order_placed', ['order' => $order->number]);
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.module_order', ['number' => $order->number]))
                ->actions([Action::make('open')->label(__('billing_panel.common.open'))->url(OrderResource::getUrl('view', ['record' => $order]))])
                ->send();
        }, sudo: false, expected: self::EXPECTED);
    }

    /** Etkin modülü dönem sonunda kaldırmak üzere işaretler (iade/alacak yok). */
    public static function removeModule(): Action
    {
        $action = Action::make('removeModule')
            ->label(__('billing_panel.subscriptions.actions.remove_module'))
            ->icon(Heroicon::OutlinedMinusCircle)
            ->color('warning')
            ->visible(fn (Subscription $record): bool => $record->status->isLive() && self::removableItems($record) !== [])
            ->authorize(fn (Subscription $record): bool => Gate::allows('update', $record))
            ->modalHeading(__('billing_panel.subscriptions.actions.remove_module'))
            ->modalDescription(__('billing_panel.subscriptions.actions.remove_module_hint'))
            ->schema(fn (Subscription $record): array => [
                Select::make('item_id')->label(__('billing_panel.fields.module'))->required()->options(self::removableItems($record)),
            ]);

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('update', $subscription), 403);

            $item = $subscription->items()->whereKey($data['item_id'])->firstOrFail();
            app(SubscriptionService::class)->scheduleModuleRemoval($item);

            BillingAudit::record($subscription, 'subscription_module_removal_scheduled', ['module' => $item->module_id]);
            Notification::make()->success()->title(__('billing_panel.subscriptions.notifications.module_removal'))->send();
        }, sudo: false, expected: self::EXPECTED);
    }

    /** Plan değişimi: yükseltme orantılı farkla sipariş açar, düşürme dönem sonuna planlanır. */
    public static function changePlan(): Action
    {
        $action = Action::make('changePlan')
            ->label(__('billing_panel.subscriptions.actions.change_plan'))
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->visible(fn (Subscription $record): bool => $record->status->isLive())
            ->authorize(fn (Subscription $record): bool => Gate::allows('update', $record))
            ->modalHeading(__('billing_panel.subscriptions.actions.change_plan'))
            ->modalDescription(__('billing_panel.subscriptions.actions.change_plan_hint'))
            ->schema([
                Select::make('plan_id')->label(__('billing_panel.fields.plan'))->required()
                    ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all()),
            ]);

        return CriticalAction::wrap($action, function (array $data, Subscription $subscription): void {
            abort_unless(Gate::allows('update', $subscription), 403);

            $order = app(SubscriptionService::class)->changePlan($subscription, Plan::query()->findOrFail((int) $data['plan_id']));

            BillingAudit::record($subscription, 'subscription_plan_changed', ['plan' => $data['plan_id'], 'order' => $order?->number]);

            $notification = Notification::make()->success()->title(
                $order === null ? __('billing_panel.subscriptions.notifications.plan_scheduled') : __('billing_panel.subscriptions.notifications.plan_order', ['number' => $order->number]),
            );

            if ($order !== null) {
                $notification->actions([Action::make('open')->label(__('billing_panel.common.open'))->url(OrderResource::getUrl('view', ['record' => $order]))]);
            }

            $notification->send();
        }, sudo: false, expected: self::EXPECTED);
    }

    /**
     * Kaldırılabilir (etkin) modül kalemleri: kalem kimliği => modül adı.
     *
     * @return array<int, string>
     */
    private static function removableItems(Subscription $subscription): array
    {
        return $subscription->items()
            ->with('module')
            ->where('kind', ItemKind::Module->value)
            ->where('status', ItemStatus::Active->value)
            ->get()
            ->mapWithKeys(fn (SubscriptionItem $item): array => [$item->id => (string) $item->module?->name])
            ->all();
    }
}
