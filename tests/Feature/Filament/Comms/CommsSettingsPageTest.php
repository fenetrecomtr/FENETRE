<?php

use App\Auth\Permission;
use App\Filament\Pages\Comms\ManageCommsSettings;
use App\Models\User;
use App\Services\Comms\Dns\DnsResolver;
use App\Services\Comms\Transport\SmsGatewayManager;
use App\Settings\CommsSettings;
use App\Support\Security\SudoMode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

const COMMS_SECRET = 'S3cret-Smtp-Pass-9';

/** Birincil SMTP profilini dolduran form verisi. */
function smtpFormData(array $overrides = []): array
{
    return ['mail_primary' => array_replace(['enabled' => true, 'host' => 'smtp.provider.test', 'port' => 587, 'encryption' => 'tls', 'username' => 'gonderen', 'password' => COMMS_SECRET, 'timeout' => 10], $overrides)];
}

it('saves the SMTP profile, encrypts the secret and applies it to the runtime configuration', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)
        ->fillForm([...smtpFormData(), 'from_address' => 'bildirim@sirket.test', 'from_name' => 'Şirket'])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = (string) DB::table('settings')->where('group', 'comms')->where('name', 'mail_primary')->value('payload');

    expect($stored)->not->toContain(COMMS_SECRET)
        ->and(app(CommsSettings::class)->mail_primary['password'])->toBe(COMMS_SECRET)
        ->and(config('mail.mailers.comms_primary.host'))->toBe('smtp.provider.test')
        ->and(config('mail.mailers.comms_primary.password'))->toBe(COMMS_SECRET)
        ->and(config('comms.mail.transports'))->toBe(['mailer:comms_primary'])
        ->and(config('mail.from.address'))->toBe('bildirim@sirket.test');
});

it('never fills the secret back into the form or the activity log', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    $page = Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData())->call('save');

    $page->assertFormSet(['mail_primary.password' => null]);
    expect($page->html())->not->toContain(COMMS_SECRET)
        ->and(Activity::query()->get()->toJson())->not->toContain(COMMS_SECRET);
});

it('keeps the saved secret when the password field is left empty and the destination is unchanged', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData())->call('save');
    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData(['password' => '', 'timeout' => 20]))->call('save');

    $settings = app()->make(CommsSettings::class);

    expect($settings->mail_primary['password'])->toBe(COMMS_SECRET)
        ->and($settings->mail_primary['timeout'])->toBe(20);
});

it('drops the saved password when the SMTP destination changes without a new password', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData())->call('save');
    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData(['password' => '', 'host' => 'baska.provider.test']))->call('save');

    $settings = app()->make(CommsSettings::class);

    expect($settings->mail_primary['host'])->toBe('baska.provider.test')
        ->and($settings->mail_primary['password'])->toBeNull();
});

it('asks for the password before the destination of a stored secret changes', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();
    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData())->call('save');

    // Parola doğrulama penceresi kapanır: hedef değişimi artık sudo ister ve hiçbir şey yazılmaz.
    SudoMode::forget();

    Livewire::test(ManageCommsSettings::class)
        ->fillForm(smtpFormData(['password' => '', 'host' => 'saldirgan.example.test']))
        ->call('save')
        ->assertActionMounted('confirmSudo');

    expect(app(CommsSettings::class)->mail_primary['host'])->toBe('smtp.provider.test')
        ->and(app(CommsSettings::class)->mail_primary['password'])->toBe(COMMS_SECRET);
});

it('does not let a manage-only role redirect a stored SMTP password to another host', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);
    withSudo();
    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData())->call('save');

    $manager = User::factory()->admin()->create();
    $this->actingAs($manager);
    withSudo();

    // Sır yönetimi iznini kaldırılmış yönetici: yalnız `settings_mail.manage` ile kalır.
    Gate::before(fn (?User $user, string $ability): ?bool => $ability === Permission::SettingsMailManageSecrets->value ? false : null);

    Livewire::test(ManageCommsSettings::class)
        ->fillForm(smtpFormData(['password' => '', 'host' => 'saldirgan.example.test', 'username' => 'baska']))
        ->call('save');

    $stored = app(CommsSettings::class)->mail_primary;

    expect($stored['host'])->toBe('smtp.provider.test')
        ->and($stored['username'])->toBe('gonderen')
        ->and($stored['password'])->toBe(COMMS_SECRET);
});

it('rejects internal addresses as SMTP and IMAP hosts', function (string $host) {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)
        ->fillForm(smtpFormData(['host' => $host]))
        ->call('save')
        ->assertHasFormErrors(['mail_primary.host']);

    Livewire::test(ManageCommsSettings::class)
        ->fillForm(['imap' => ['host' => $host]])
        ->call('save')
        ->assertHasFormErrors(['imap.host']);
})->with(['127.0.0.1', '10.0.0.5', '169.254.169.254', 'localhost', 'db.internal', '2130706433']);

it('asks for the password before storing a new secret and stores nothing meanwhile', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageCommsSettings::class)
        ->fillForm(smtpFormData())
        ->call('save')
        ->assertActionMounted('confirmSudo');

    expect(app(CommsSettings::class)->mail_primary['password'])->toBeNull();
});

it('denies the page to roles without any communication settings permission', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(ManageCommsSettings::getUrl())->assertForbidden();
})->with(['viewer', 'support', 'editor']);

it('opens the page for administrators', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->get(ManageCommsSettings::getUrl())->assertSuccessful();
});

it('keeps the primary profile off when it is not enabled', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)->fillForm(smtpFormData(['enabled' => false]))->call('save');

    expect(config('comms.mail.transports'))->not->toContain('mailer:comms_primary');
});

it('runs the DNS health check on demand with the resolver abstraction', function () {
    $this->actingAs(User::factory()->owner()->create());
    config(['comms.mail.dns.domain' => 'sirket.test', 'comms.mail.dns.dkim_selectors' => ['s1']]);

    app()->bind(DnsResolver::class, fn () => new class implements DnsResolver
    {
        public function txt(string $host): array
        {
            return str_starts_with($host, '_dmarc.') ? ['v=DMARC1; p=reject'] : ($host === 'sirket.test' ? ['v=spf1 include:_spf.provider.test -all'] : []);
        }
    });

    $page = Livewire::test(ManageCommsSettings::class);
    expect($page->get('dnsResults'))->toBeNull();

    $page->callAction('checkDns');

    $results = collect($page->get('dnsResults'))->keyBy('check');

    expect($results['spf']['status'])->toBe('ok')
        ->and($results['dmarc']['status'])->toBe('ok')
        ->and($results['dkim']['status'])->not->toBe('ok');
});

it('saves Twilio credentials encrypted, never echoes the token and routes by country code in auto mode', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    $page = Livewire::test(ManageCommsSettings::class)
        ->fillForm(['sms_driver' => 'auto', 'twilio' => ['account_sid' => 'AC999', 'from' => '+15005550006', 'password' => 'twilio-secret-token'], 'netgsm' => ['usercode' => 'u1', 'password' => 'ng-secret', 'header' => 'HDR']])
        ->call('save')
        ->assertHasNoFormErrors();

    $stored = (string) DB::table('settings')->where('group', 'comms')->where('name', 'twilio')->value('payload');

    expect($stored)->not->toContain('twilio-secret-token')
        ->and(app(CommsSettings::class)->twilio['password'])->toBe('twilio-secret-token')
        ->and($page->html())->not->toContain('twilio-secret-token')
        ->and(Activity::query()->get()->toJson())->not->toContain('twilio-secret-token')
        ->and(config('comms.sms.twilio.account_sid'))->toBe('AC999')
        ->and(app(SmsGatewayManager::class)->driverFor('+4915112345678')->name())->toBe('twilio')
        ->and(app(SmsGatewayManager::class)->driverFor('+905321112233')->name())->toBe('netgsm');
});

it('drops the saved Twilio token when the account sid changes without a new token', function () {
    $this->actingAs(User::factory()->owner()->create());
    withSudo();

    Livewire::test(ManageCommsSettings::class)->fillForm(['twilio' => ['account_sid' => 'AC1', 'from' => '+15005550006', 'password' => 'first-token']])->call('save');
    Livewire::test(ManageCommsSettings::class)->fillForm(['twilio' => ['account_sid' => 'AC2', 'from' => '+15005550006', 'password' => null]])->call('save');

    expect(app(CommsSettings::class)->twilio['account_sid'])->toBe('AC2')
        ->and(app(CommsSettings::class)->twilio['password'] ?? null)->toBeEmpty();
});
