<?php

namespace App\Filament\Resources\Billing\Orders\Actions;

use App\Auth\Permission;
use App\Enums\Billing\OrderSource;
use App\Enums\Billing\OrderStatus;
use App\Enums\Billing\OrderType;
use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Filament\Resources\Billing\Orders\OrderResource;
use App\Filament\Resources\Billing\Support\BillingAudit;
use App\Filament\Resources\Billing\Support\CriticalAction;
use App\Models\Billing\Order;
use App\Models\Billing\Payment;
use App\Models\Customer;
use App\Models\Module;
use App\Models\Plan;
use App\Services\Billing\Checkout\CheckoutLinks;
use App\Services\Billing\Coupons\CouponRejected;
use App\Services\Billing\Fulfillment\FulfillmentService;
use App\Services\Billing\Fulfillment\ManualPaymentRejected;
use App\Services\Billing\Fulfillment\ManualPaymentService;
use App\Services\Billing\Orders\InvalidTransition;
use App\Services\Billing\Orders\OrderService;
use App\Services\Billing\Orders\PlaceOrderRequest;
use App\Services\Billing\Pricing\PriceUnavailable;
use App\Services\Billing\Pricing\QuoteItem;
use App\Services\Billing\Subscriptions\SubscriptionService;
use App\Services\Billing\Tax\TaxBlocked;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

/** Sipariş eylemleri; liste ve ayrıntı sayfası aynı tanımları kullanır. Tüm iş kuralları servislerdedir. */
final class OrderActions
{
    /** Yönetici adına sipariş oluşturur (fiyat ve vergi sunucuda hesaplanır, formdan tutar alınmaz). */
    public static function create(): Action
    {
        $action = Action::make('createOrder')
            ->label(__('billing_panel.orders.actions.create'))
            ->icon(Heroicon::OutlinedPlus)
            ->authorize(fn (): bool => Gate::allows('create', Order::class))
            ->modalWidth('2xl')
            ->schema([
                Select::make('customer_id')
                    ->label(__('billing_panel.fields.customer'))
                    ->searchable()
                    ->required()
                    ->getSearchResultsUsing(fn (string $search): array => Customer::query()->where('name', 'like', '%'.$search.'%')->orderBy('name')->limit(25)->pluck('name', 'id')->all())
                    ->getOptionLabelUsing(fn ($value): ?string => Customer::query()->find((int) $value)?->name),
                Select::make('currency')->label(__('billing_panel.fields.currency'))->options(Currency::class)->required()->default(Currency::TRY->value),
                Select::make('billing_period')->label(__('billing_panel.fields.period'))->options(BillingPeriod::class)->required()->default(BillingPeriod::Monthly->value),
                Select::make('plan_id')
                    ->label(__('billing_panel.fields.plan'))
                    ->required()
                    ->options(fn (): array => Plan::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all()),
                Select::make('module_ids')
                    ->label(__('billing_panel.fields.modules'))
                    ->multiple()
                    ->options(fn (): array => Module::query()->where('is_active', true)->orderBy('sort_order')->get()->mapWithKeys(fn ($item): array => [$item->id => $item->name])->all()),
                TextInput::make('coupon_code')->label(__('billing_panel.fields.coupon_code'))->maxLength(40)->extraInputAttributes(['class' => 'font-mono']),
                Textarea::make('notes')->label(__('billing_panel.fields.notes'))->rows(2)->maxLength(1000),
            ]);

        return $action->action(function (array $data, Action $self): void {
            abort_unless(Gate::allows('create', Order::class), 403);

            try {
                $order = app(OrderService::class)->place(new PlaceOrderRequest(
                    Customer::query()->findOrFail((int) $data['customer_id']),
                    $data['currency']->value,
                    $data['billing_period'],
                    [
                        QuoteItem::plan((int) $data['plan_id']),
                        ...array_values(array_map(fn ($id): QuoteItem => QuoteItem::module((int) $id), $data['module_ids'] ?? [])),
                    ],
                    $data['billing_period'] === BillingPeriod::OneTime ? OrderType::OneTime : OrderType::NewSubscription,
                    OrderSource::Admin,
                    filled($data['coupon_code'] ?? null) ? strtoupper(trim($data['coupon_code'])) : null,
                    notes: $data['notes'] ?? null,
                ));
            } catch (TaxBlocked|CouponRejected $exception) {
                self::fail($exception->reason->getLabel());
                $self->halt();

                return;
            } catch (PriceUnavailable $exception) {
                self::fail($exception->getMessage());
                $self->halt();

                return;
            }

            BillingAudit::record($order, 'order_created_by_admin', ['number' => $order->number]);

            Notification::make()->success()->title(__('billing_panel.orders.notifications.created', ['number' => $order->number]))
                ->actions([Action::make('open')->label(__('billing_panel.common.open'))->url(OrderResource::getUrl('view', ['record' => $order]))])
                ->send();
        });
    }

    /** Havale/EFT ödemesini dekont numarasıyla onaylar; kartlı ödemeyle aynı karşılama hattından geçer (parola doğrulamalı). */
    public static function manualPayment(): Action
    {
        $action = Action::make('manualPayment')
            ->label(__('billing_panel.orders.actions.manual_payment'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::Pending, OrderStatus::Failed], true))
            ->authorize(fn (): bool => Gate::allows('recordManual', Payment::class))
            ->modalHeading(__('billing_panel.orders.actions.manual_payment'))
            ->modalDescription(__('billing_panel.orders.actions.manual_payment_hint'))
            ->schema(fn (): array => [
                TextInput::make('reference')->label(__('billing_panel.fields.bank_reference'))->required()->maxLength(120),
                DateTimePicker::make('received_at')->label(__('billing_panel.fields.received_at'))->default(now())->maxDate(now())->seconds(false),
                ...CriticalAction::sudoFields(),
            ]);

        return CriticalAction::wrap($action, function (array $data, Order $order): void {
            abort_unless(Gate::allows('recordManual', Payment::class), 403);

            $result = app(ManualPaymentService::class)->approve($order, $data['reference'], isset($data['received_at']) ? now()->parse($data['received_at']) : null);

            BillingAudit::record($order, 'manual_payment_approved', ['reference' => $data['reference'], 'payment' => $result['payment']->public_id]);

            // Farkı eskimiş plan değişikliğinde para kaydedilir ama sipariş karşılanmaz (karşılama kuyrukta olsa da).
            if (self::isHeld($order->fresh())) {
                self::warnHeld();

                return;
            }

            Notification::make()->success()->title(__('billing_panel.orders.notifications.manual_paid'))->send();
        }, expected: [ManualPaymentRejected::class]);
    }

    /** Bekleyen siparişi iptal eder; kupon hakkı serbest kalır. */
    public static function cancel(): Action
    {
        $action = Action::make('cancelOrder')
            ->label(__('billing_panel.orders.actions.cancel'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Order $record): bool => $record->status->isCancellable())
            ->authorize(fn (Order $record): bool => Gate::allows('cancel', $record))
            ->modalHeading(__('billing_panel.orders.actions.cancel'))
            ->schema([
                Textarea::make('reason')->label(__('billing_panel.fields.reason'))->required()->maxLength(250)->rows(2),
            ]);

        return CriticalAction::wrap($action, function (array $data, Order $order): void {
            abort_unless(Gate::allows('cancel', $order), 403);

            app(OrderService::class)->cancel($order, $data['reason']);

            BillingAudit::record($order, 'order_cancelled', ['reason' => $data['reason']]);
            Notification::make()->success()->title(__('billing_panel.orders.notifications.cancelled'))->send();
        }, sudo: false, expected: [InvalidTransition::class]);
    }

    /** Ödemesi alınmış ama yetkileri yazılmamış siparişi yeniden karşılar (idempotent). */
    public static function refulfill(): Action
    {
        $action = Action::make('refulfillOrder')
            ->label(__('billing_panel.orders.actions.refulfill'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->requiresConfirmation()
            ->modalDescription(__('billing_panel.orders.actions.refulfill_hint'))
            ->visible(fn (Order $record): bool => $record->status === OrderStatus::Paid)
            ->authorize(fn (): bool => Gate::allows(Permission::OrdersUpdate->value));

        return CriticalAction::wrap($action, function (array $data, Order $order): void {
            abort_unless(Gate::allows(Permission::OrdersUpdate->value), 403);

            // Karşılanamayan (ör. farkı eskimiş plan değişikliği) sipariş hata vermez, incelemeye alınmış olarak döner.
            if (app(FulfillmentService::class)->fulfill($order)->fulfilled_at === null) {
                BillingAudit::record($order, 'order_refulfill_held');
                self::warnHeld();

                return;
            }

            BillingAudit::record($order, 'order_refulfilled');
            Notification::make()->success()->title(__('billing_panel.orders.notifications.refulfilled'))->send();
        }, sudo: false);
    }

    /** Müşteriye iletilecek imzalı ödeme bağlantısını üretir (ödeme sayfası yayındaysa). */
    public static function payLink(): Action
    {
        return Action::make('payLink')
            ->label(__('billing_panel.orders.actions.pay_link'))
            ->icon(Heroicon::OutlinedLink)
            ->visible(fn (Order $record): bool => in_array($record->status, [OrderStatus::Pending, OrderStatus::Failed], true))
            ->authorize(fn (): bool => Gate::allows(Permission::PaymentsCreate->value))
            ->modalHeading(__('billing_panel.orders.actions.pay_link'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('billing_panel.common.close'))
            ->fillForm(fn (Order $record): array => ['url' => self::payUrl($record)])
            ->schema([
                TextInput::make('url')
                    ->label(__('billing_panel.fields.pay_link'))
                    ->readOnly()
                    ->copyable()
                    ->placeholder(__('billing_panel.orders.pay_link_unavailable'))
                    ->helperText(fn (): string => Route::has('billing.pay') ? __('billing_panel.orders.pay_link_hint') : __('billing_panel.orders.pay_link_unavailable')),
            ]);
    }

    /** Ödemesi alınmış sipariş farkı eskimiş bir plan değişikliği olduğu için karşılanmayacak mı? */
    private static function isHeld(Order $order): bool
    {
        return $order->fulfilled_at === null && $order->type === OrderType::PlanChange && app(SubscriptionService::class)->isStalePlanChange($order);
    }

    /** Karşılanmayan siparişin kalıcı uyarısı. */
    private static function warnHeld(): void
    {
        Notification::make()->warning()->persistent()
            ->title(__('billing_panel.orders.notifications.refulfill_held'))
            ->body(__('billing_panel.orders.notifications.refulfill_held_body'))
            ->send();
    }

    /** Siparişin imzalı ödeme adresi (kök yapılandırılmış temel adrestir); `billing.pay` rotası yayında değilse null. */
    private static function payUrl(Order $order): ?string
    {
        return Route::has('billing.pay') ? app(CheckoutLinks::class)->payUrl($order) : null;
    }

    private static function fail(string $message): void
    {
        Notification::make()->danger()->title(__('billing_panel.common.action_failed'))->body($message)->send();
    }
}
