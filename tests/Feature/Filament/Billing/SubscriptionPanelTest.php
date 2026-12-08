<?php

use App\Enums\Billing\ItemStatus;
use App\Enums\Billing\OrderType;
use App\Enums\Billing\SubscriptionStatus;
use App\Filament\Resources\Billing\Subscriptions\Pages\ViewSubscription;
use App\Models\Billing\Order;
use App\Models\User;
use App\Services\Billing\Pricing\QuoteItem;
use Livewire\Livewire;
use Tests\Feature\Billing\Fulfillment\PurchaseScenario;
use Tests\Support\Billing\BillingFixtures;

beforeEach(function () {
    $this->scenario = new PurchaseScenario;
    PurchaseScenario::captureNotifications();
    $this->actingAs(User::factory()->owner()->create());
    session(['sudo_confirmed_at' => now()->timestamp]);

    ['subscription' => $this->subscription] = $this->scenario->purchase();
});

it('schedules a cancellation at period end and resumes it', function () {
    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('cancelSubscription', data: ['timing' => 'period_end', 'reason' => 'admin']);

    expect($this->subscription->refresh()->cancel_at_period_end)->toBeTrue()
        ->and($this->subscription->status)->toBe(SubscriptionStatus::Active);

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->assertActionHidden('cancelSubscription')
        ->callAction('resumeSubscription');

    expect($this->subscription->refresh()->cancel_at_period_end)->toBeFalse();
});

it('cancels immediately', function () {
    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('cancelSubscription', data: ['timing' => 'now', 'reason' => 'admin', 'note' => 'Talep üzerine']);

    expect($this->subscription->refresh()->status)->toBe(SubscriptionStatus::Cancelled);
});

it('extends the period as a goodwill gesture and records the reason', function () {
    $before = $this->subscription->current_period_end;

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('extendSubscription', data: ['days' => 10, 'reason' => 'Kesinti telafisi'])
        ->assertHasNoActionErrors();

    expect($this->subscription->refresh()->current_period_end->equalTo($before->addDays(10)))->toBeTrue();
});

it('places a prorated add-module order for the subscription', function () {
    $extra = BillingFixtures::module('inventory', ['TRY' => ['monthly' => '150.00']]);

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('addModule', data: ['module_id' => $extra->id]);

    $order = Order::query()->where('type', OrderType::AddModule->value)->sole();

    expect($order->subscription_id)->toBe($this->subscription->id);
});

it('upgrades the plan with a prorated difference order', function () {
    $bigger = BillingFixtures::plan('enterprise', ['TRY' => ['monthly' => '3000.00']]);

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('changePlan', data: ['plan_id' => $bigger->id]);

    expect(Order::query()->where('type', OrderType::PlanChange->value)->count())->toBe(1);
});

it('schedules a module removal for the period end', function () {
    $module = $this->scenario->module;
    $order = $this->scenario->placeOrder([QuoteItem::module($module->id)], OrderType::AddModule, $this->subscription);
    $this->scenario->succeed($this->scenario->openPayment($order), null);

    $item = $this->subscription->items()->where('module_id', $module->id)->firstOrFail();

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->callAction('removeModule', data: ['item_id' => $item->id]);

    expect($item->refresh()->status)->toBe(ItemStatus::ScheduledRemoval);
});

it('keeps support and viewers away from subscription changes', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    Livewire::test(ViewSubscription::class, ['record' => $this->subscription->public_id])
        ->assertActionHidden('cancelSubscription')
        ->assertActionHidden('extendSubscription')
        ->assertActionHidden('changePlan');
})->with(['support', 'viewer']);
