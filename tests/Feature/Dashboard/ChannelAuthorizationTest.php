<?php

use App\Auth\Permission;
use App\Broadcasting\PanelChannelAuthorizer;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;
use App\Support\Dashboard\Realtime\RealtimeClientConfig;
use Illuminate\Support\Facades\Broadcast;

/** Kanal yetkisini gerçek yetkilendirme uç noktasından sınar. */
function dashAuthorizeChannel(User $user, string $channel)
{
    return test()->actingAs($user)->postJson('/broadcasting/auth', ['channel_name' => 'private-'.$channel, 'socket_id' => '1234.5678']);
}

beforeEach(function () {
    // Test ortamının `null` yayıncısı kanal yetkisini doğrulamaz; gerçek (Reverb) yayıncıya geçilip kanallar yeniden kaydedilir.
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key', 'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
    Broadcast::purge();
    require base_path('routes/channels.php');
});

it('authorizes each domain channel only for roles that hold the matching permission', function (string $role, array $expected) {
    $user = User::factory()->{$role}()->create();

    foreach (DashboardDomain::cases() as $domain) {
        $status = dashAuthorizeChannel($user, $domain->channel())->status();

        expect($status === 200)->toBe($expected[$domain->value], "{$role} / {$domain->channel()}");
    }
})->with([
    'owner sees everything' => ['owner', array_fill_keys(array_column(DashboardDomain::cases(), 'value'), true)],
    'admin sees everything' => ['admin', array_fill_keys(array_column(DashboardDomain::cases(), 'value'), true)],
    'support sees operations but not security or activity' => ['support', [
        'customers' => true, 'licenses' => true, 'payments' => true, 'renewals' => true, 'support' => true,
        'monitoring' => true, 'module_requests' => true, 'security' => false, 'activity' => false, 'content' => true,
    ]],
    'editor sees customers only' => ['editor', [
        'customers' => true, 'licenses' => false, 'payments' => false, 'renewals' => false, 'support' => false,
        'monitoring' => false, 'module_requests' => false, 'security' => false, 'activity' => false, 'content' => true,
    ]],
]);

it('rejects an inactive account on every channel', function () {
    $user = User::factory()->owner()->create(['is_active' => false]);

    foreach (DashboardDomain::cases() as $domain) {
        expect(PanelChannelAuthorizer::canJoin($user, $domain))->toBeFalse();
    }
});

it('rejects guests', function () {
    $this->postJson('/broadcasting/auth', ['channel_name' => 'private-panel.customers', 'socket_id' => '1234.5678'])->assertForbidden();
});

it('lets a user join only their own notification channel', function () {
    $user = User::factory()->owner()->create();
    $other = User::factory()->owner()->create();

    expect(dashAuthorizeChannel($user, 'App.Models.User.'.$user->id)->status())->toBe(200)
        ->and(dashAuthorizeChannel($user, 'App.Models.User.'.$other->id)->status())->toBe(403);
});

it('rejects a user channel id that only starts with the own id', function () {
    $user = User::factory()->owner()->create();

    expect(PanelChannelAuthorizer::canJoinUserChannel($user, (string) $user->id))->toBeTrue()
        ->and(PanelChannelAuthorizer::canJoinUserChannel($user, $user->id.'abc'))->toBeFalse()
        ->and(PanelChannelAuthorizer::canJoinUserChannel($user, '0'.$user->id))->toBeFalse();
});

it('maps every domain channel to the permission its widget requires', function () {
    expect(PanelChannelAuthorizer::permissionFor(DashboardDomain::Renewals))->toBe(Permission::RenewalsView);
});

it('refuses channels that are not registered, such as public-style guesses', function () {
    $user = User::factory()->owner()->create();

    expect(dashAuthorizeChannel($user, 'panel.unknown')->status())->toBe(403)
        ->and(dashAuthorizeChannel($user, 'panel.customers.1')->status())->toBe(403);
});

it('gives the client only the channels the user may join and never a secret', function () {
    config(['panel.realtime.enabled' => true]);
    $editor = User::factory()->editor()->create();

    $config = RealtimeClientConfig::forUser($editor);
    $meta = (string) RealtimeClientConfig::metaTag($editor);

    expect($config['enabled'])->toBeTrue()
        ->and($config['channels'])->toBe(['panel.customers', 'panel.content'])
        ->and($config['key'])->toBe('test-key')
        ->and(json_encode($config))->not->toContain('test-secret')
        ->and($meta)->toContain('name="panel-realtime"')->not->toContain('test-secret')
        ->and((string) RealtimeClientConfig::metaTag(null))->toBe('');
});

it('keeps realtime off for the client when disabled and still ships the polling intervals', function () {
    config(['panel.realtime.enabled' => false]);

    $config = RealtimeClientConfig::forUser(User::factory()->owner()->create());

    expect($config)->toBe(['enabled' => false, 'pollFallbackSeconds' => 20, 'pollBaselineSeconds' => 90]);
});

it('rejects a guest on a channel name without the private prefix instead of failing', function () {
    $this->postJson('/broadcasting/auth', ['channel_name' => 'App.Models.User.1', 'socket_id' => '1234.5678'])->assertForbidden();
});

it('signs only private channels, never presence or prefix-less names', function (string $channel) {
    $user = User::factory()->owner()->create();

    $this->actingAs($user)->postJson('/broadcasting/auth', ['channel_name' => $channel, 'socket_id' => '1234.5678'])->assertForbidden();
})->with(['presence-panel.customers', 'panel.customers', 'presence-App.Models.User.1', 'public-monitoring']);
