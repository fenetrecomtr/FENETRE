<?php

use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\SeoSettings;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;

function enableSecurityTxt(string $expires): void
{
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ['security@example.com'];
    $settings->security_expires = $expires;
    $settings->save();
    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);
}

it('is scheduled daily', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, 'security-txt:check'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('0 0 * * *');
});

it('does nothing while security.txt is disabled', function () {
    User::factory()->owner()->create();

    $this->artisan('security-txt:check')->assertSuccessful();

    expect(DB::table('notifications')->count())->toBe(0);
});

it('stays quiet when the expiry is far away', function () {
    User::factory()->owner()->create();
    enableSecurityTxt(now()->addMonths(6)->toDateString());

    $this->artisan('security-txt:check')->assertSuccessful();

    expect(DB::table('notifications')->count())->toBe(0);
});

it('notifies active administrators in their own language when the expiry is within 30 days', function () {
    $tr = User::factory()->owner()->create(['locale' => 'tr']);
    $de = User::factory()->owner()->create(['locale' => 'de']);
    $inactive = User::factory()->owner()->create();
    $inactive->forceFill(['is_active' => false])->save();
    enableSecurityTxt(now()->addDays(10)->toDateString());

    $this->artisan('security-txt:check')->assertSuccessful();

    expect(DB::table('notifications')->count())->toBe(2)
        ->and($tr->notifications()->first()->data['title'])->toBe('security.txt Süresi Dolmak Üzere')
        ->and($de->notifications()->first()->data['title'])->toBe('security.txt läuft bald ab')
        ->and($inactive->notifications()->count())->toBe(0);
});

it('stops publishing an expired security.txt and raises a critical notification', function () {
    $admin = User::factory()->owner()->create(['locale' => 'en']);
    enableSecurityTxt(now()->addMonths(6)->toDateString());
    $this->get('/.well-known/security.txt')->assertOk();

    $this->travelTo(now()->addMonths(7));

    $this->get('/.well-known/security.txt')->assertNotFound();

    $this->artisan('security-txt:check')->assertSuccessful();

    expect($admin->notifications()->first()->data['title'])->toBe('security.txt Has Expired')
        ->and($admin->notifications()->first()->data['status'])->toBe('danger');
});

it('sends the same warning to an administrator only once per reminder window', function () {
    $admin = User::factory()->owner()->create(['locale' => 'tr']);
    enableSecurityTxt(now()->addDays(10)->toDateString());

    $this->artisan('security-txt:check')->assertSuccessful();
    $this->artisan('security-txt:check')->assertSuccessful();

    expect($admin->notifications()->count())->toBe(1);
});
