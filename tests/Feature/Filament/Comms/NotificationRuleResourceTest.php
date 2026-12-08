<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Filament\Resources\Comms\Rules\NotificationRuleResource;
use App\Filament\Resources\Comms\Rules\Pages\ListNotificationRules;
use App\Models\Comms\NotificationRule;
use App\Models\User;
use Database\Seeders\Comms\CommsSeeder;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    $this->seed(CommsSeeder::class);
});

/** Kilitli olmayan, kritik olmayan bir yönetici hücresi. */
function toggleableRule(): NotificationRule
{
    return NotificationRule::query()
        ->where('event', NotificationEvent::LicenseModuleRequested->value)
        ->where('channel', MessageChannel::Mail->value)
        ->where('audience_type', NotificationRule::TYPE_ROLE)
        ->firstOrFail();
}

it('toggles a rule cell, records who changed it and writes an audit entry', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    $rule = toggleableRule();
    $before = $rule->is_enabled;

    Livewire::test(ListNotificationRules::class)
        ->call('updateTableColumnState', 'is_enabled', (string) $rule->getKey(), ! $before);

    expect($rule->refresh()->is_enabled)->toBe(! $before)
        ->and($rule->updated_by)->toBe($admin->getKey())
        ->and(Activity::query()->where('event', 'rule_updated')->exists())->toBeTrue();
});

it('does not change a locked cell', function () {
    $this->actingAs(User::factory()->owner()->create());
    $rule = NotificationRule::query()->where('is_locked', true)->firstOrFail();
    $before = $rule->is_enabled;

    try {
        Livewire::test(ListNotificationRules::class)->call('updateTableColumnState', 'is_enabled', (string) $rule->getKey(), ! $before);
    } catch (Throwable) {
        // Reddedilen güncelleme istisna ile de sonuçlanabilir; asıl denetim veritabanı durumudur.
    }

    expect($rule->refresh()->is_enabled)->toBe($before);
});

it('does not change cells of critical events', function () {
    $this->actingAs(User::factory()->owner()->create());
    $rule = NotificationRule::query()->where('event', NotificationEvent::SecuritySentinelTamper->value)->firstOrFail();
    $before = $rule->is_enabled;

    try {
        Livewire::test(ListNotificationRules::class)->call('updateTableColumnState', 'is_enabled', (string) $rule->getKey(), ! $before);
    } catch (Throwable) {
        // Bkz. yukarısı.
    }

    expect($rule->refresh()->is_enabled)->toBe($before);
});

it('keeps read-only roles from changing rules', function () {
    $this->actingAs(User::factory()->support()->create());
    $rule = toggleableRule();
    $before = $rule->is_enabled;

    try {
        Livewire::test(ListNotificationRules::class)->call('updateTableColumnState', 'is_enabled', (string) $rule->getKey(), ! $before);
    } catch (Throwable) {
        // Bkz. yukarısı.
    }

    expect($rule->refresh()->is_enabled)->toBe($before);
});

it('denies the rule list to roles without the view permission', function () {
    $this->actingAs(User::factory()->editor()->create());

    $this->get(NotificationRuleResource::getUrl('index'))->assertForbidden();
});

it('lets an admin filter rules by channel', function () {
    $this->actingAs(User::factory()->admin()->create());

    $page = Livewire::test(ListNotificationRules::class)->filterTable('channel', 'mail');

    $channels = $page->instance()->getTableRecords()->pluck('channel')->map(fn ($channel) => $channel->value)->unique()->all();

    expect($channels)->toBe(['mail']);
});
