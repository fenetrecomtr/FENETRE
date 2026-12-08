<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/** Kanal yetkisini gerçek yetkilendirme uç noktasından sınar. */
function liveAuthorize(?User $user, string $channel)
{
    $request = $user === null ? test() : test()->actingAs($user);

    return $request->postJson('/broadcasting/auth', ['channel_name' => 'private-'.$channel, 'socket_id' => '1234.5678']);
}

beforeEach(function (): void {
    // Test ortamının `null` yayıncısı kanal yetkisini doğrulamaz; gerçek (Reverb) yayıncıya geçilip kanallar yeniden kaydedilir.
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'test-key', 'broadcasting.connections.reverb.secret' => 'test-secret', 'broadcasting.connections.reverb.app_id' => 'test-app']);
    Broadcast::purge();
    require base_path('routes/channels.php');
});

it('lets only roles with monitoring.view join the monitoring channels', function (string $role, bool $allowed): void {
    $user = User::factory()->{$role}()->create();

    expect(liveAuthorize($user, 'monitoring')->status() === 200)->toBe($allowed, "{$role} / monitoring")
        ->and(liveAuthorize($user, 'monitoring.monitor.01JABCDEFGHJKMNPQRSTVWXYZ0')->status() === 200)->toBe($allowed, "{$role} / monitoring.monitor");
})->with([
    'owner' => ['owner', true],
    'admin' => ['admin', true],
    'support' => ['support', true],
    'editor' => ['editor', false],
]);

it('rejects an inactive account', function (): void {
    $user = User::factory()->owner()->create(['is_active' => false]);

    expect(liveAuthorize($user, 'monitoring')->status())->toBe(403);
});

it('rejects guests', function (): void {
    liveAuthorize(null, 'monitoring')->assertForbidden();
});

it('registers both channels as private channels', function (): void {
    expect(array_keys(Broadcast::driver()->getChannels()->all()))->toContain('monitoring', 'monitoring.monitor.{publicId}');
});
