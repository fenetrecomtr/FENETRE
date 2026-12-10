<?php

use App\Enums\UserRole;
use App\Filament\Resources\Activities\ActivityResource;
use App\Filament\Resources\Activities\Pages\ListActivities;
use App\Filament\Resources\Activities\Pages\ViewActivity;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Support\Activity\SanitizedLogActivityAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => Filament::setCurrentPanel('admin'));

describe('what is recorded', function () {
    it('records a model change once with its causer and only the changed fields', function () {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);
        Activity::query()->delete();

        $customer->update(['name' => 'Yeni Ad A.Ş.']);

        $entries = Activity::query()->where('log_name', 'customers')->get();

        expect($entries)->toHaveCount(1)
            ->and($entries->first()->causer_id)->toBe($admin->id)
            ->and($entries->first()->attribute_changes['attributes'])->toBe(['name' => 'Yeni Ad A.Ş.'])
            ->and($entries->first()->attribute_changes['old'])->toBe(['name' => 'Örnek A.Ş.']);
    });

    it('masks personal customer fields but keeps the field name', function () {
        $customer = Customer::create(['type' => 'individual', 'name' => 'Kişi', 'email' => 'gizli@example.com', 'phone' => '+905551112233', 'locale' => 'tr']);
        $customer->update(['email' => 'baska@example.com']);

        $json = json_encode(Activity::query()->where('log_name', 'customers')->get()->toArray());
        $update = Activity::query()->where('log_name', 'customers')->where('event', 'updated')->firstOrFail();

        expect($json)->not->toContain('gizli@example.com')->not->toContain('baska@example.com')->not->toContain('+905551112233')
            ->and($update->attribute_changes['attributes']['email'])->toBe(SanitizedLogActivityAction::MASK);
    });

    it('never writes secrets: not passwords, not MFA secrets, not recovery codes', function () {
        $user = User::factory()->editor()->create();
        $user->update(['password' => 'Cok-Gizli-Parola-2026']);
        $user->forceFill(['app_authentication_secret' => 'GEZDGNBVGY3TQOJQ', 'app_authentication_recovery_codes' => ['kod-bir', 'kod-iki']])->save();
        $user->forceFill(['remember_token' => 'hatirla-belirteci'])->save();
        activity('x')->withProperties(['password' => 'a-gizli', 'nested' => ['token' => 'b-gizli', 'license_key' => 'c-gizli', 'ok' => 1]])->log('test');

        $dump = json_encode(Activity::query()->get()->toArray());

        expect($dump)->not->toContain('Cok-Gizli-Parola-2026')
            ->not->toContain('GEZDGNBVGY3TQOJQ')->not->toContain('kod-bir')->not->toContain('hatirla-belirteci')
            ->not->toContain('a-gizli')->not->toContain('b-gizli')->not->toContain('c-gizli')
            ->and($dump)->toContain('"ok":1')->toContain('"log_name":"users"');
    });

    it('truncates very long values', function () {
        activity('x')->withProperties(['note' => str_repeat('a', 900)])->log('test');

        expect(mb_strlen(Activity::query()->latest('id')->firstOrFail()->getProperty('note')))->toBe(501);
    });

    it('keeps translatable catalog fields as raw json', function () {
        $plan = Plan::create(['code' => 'baslangic', 'name' => ['tr' => 'Başlangıç', 'en' => 'Starter'], 'is_active' => true]);

        $created = Activity::query()->where('log_name', 'catalog')->where('event', 'created')->firstOrFail();

        expect(json_decode($created->attribute_changes['attributes']['name'], true))->toBe(['en' => 'Starter', 'tr' => 'Başlangıç']);
    });

    it('records a settings change as an old and new difference', function () {
        $settings = app(GeneralSettings::class);
        $before = $settings->site_name;
        $settings->site_name = 'Başka Ad';
        $settings->save();

        $entry = Activity::query()->where('log_name', 'settings')->firstOrFail();

        expect($entry->attribute_changes['attributes'])->toBe(['site_name' => 'Başka Ad'])
            ->and($entry->attribute_changes['old'])->toBe(['site_name' => $before])
            ->and($entry->getProperty('settings'))->toBe(GeneralSettings::class);
    });

    it('does not record a settings save that changed nothing', function () {
        $settings = app(GeneralSettings::class);
        $settings->save();

        expect(Activity::query()->where('log_name', 'settings')->count())->toBe(0);
    });
});

describe('the log screen', function () {
    it('is visible to owners and administrators only', function (UserRole $role, bool $allowed) {
        $this->actingAs(User::factory()->state(['role' => $role])->create());

        $allowed
            ? Livewire::test(ListActivities::class)->assertSuccessful()
            : $this->get(ActivityResource::getUrl('index'))->assertForbidden();
    })->with([
        'owner' => [UserRole::Owner, true],
        'admin' => [UserRole::Admin, true],
        'editor' => [UserRole::Editor, false],
        'support' => [UserRole::Support, false],
        'viewer' => [UserRole::Viewer, false],
    ]);

    it('has no write route and refuses every write ability, even to the owner', function () {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);
        $entry = activity('x')->log('test');

        expect(array_keys(ActivityResource::getPages()))->toBe(['index', 'view'])
            ->and(ActivityResource::canCreate())->toBeFalse()
            ->and(ActivityResource::canEdit($entry))->toBeFalse()
            ->and(ActivityResource::canDelete($entry))->toBeFalse();

        foreach (['create', 'update', 'delete', 'restore', 'forceDelete'] as $ability) {
            expect(Gate::forUser($owner)->allows($ability, $entry))->toBeFalse($ability);
        }

        expect(Gate::forUser($owner)->allows('view', $entry))->toBeTrue();
    });

    it('lists and filters entries and shows the before and after table', function () {
        $this->actingAs(User::factory()->admin()->create());
        $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);
        $customer->update(['name' => 'Sonraki Ad']);
        $other = activity('security')->event('sudo_failed')->log('sudo_failed');

        $update = Activity::query()->where('log_name', 'customers')->where('event', 'updated')->firstOrFail();

        Livewire::test(ListActivities::class)
            ->assertCanSeeTableRecords([$update, $other])
            ->filterTable('log_name', ['customers'])
            ->assertCanSeeTableRecords([$update])
            ->assertCanNotSeeTableRecords([$other])
            ->resetTableFilters()
            ->filterTable('security_only', true)
            ->assertCanSeeTableRecords([$other])
            ->assertCanNotSeeTableRecords([$update]);

        Livewire::test(ViewActivity::class, ['record' => $update->getKey()])
            ->assertSee('Örnek A.Ş.')
            ->assertSee('Sonraki Ad');
    });

    it('shows an entry without changes instead of failing', function () {
        $this->actingAs(User::factory()->admin()->create());
        $entry = activity('security')->event('login')->log('login');

        Livewire::test(ViewActivity::class, ['record' => $entry->getKey()])->assertSuccessful();
    });

    it('hides the export until the password is confirmed and only offers it to the owner', function () {
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListActivities::class)->assertActionHidden('unlockExport')->assertActionHidden('export');

        $this->actingAs(User::factory()->owner()->create());
        Livewire::test(ListActivities::class)->assertActionVisible('unlockExport')->assertActionHidden('export');

        withSudo();
        Livewire::test(ListActivities::class)->assertActionHidden('unlockExport')->assertActionVisible('export');
    });
});

describe('retention', function () {
    it('deletes security entries after 730 days and others after 365', function () {
        $old = fn (string $log, int $days) => tap(activity($log)->log('x'), fn (Activity $a) => $a->forceFill(['created_at' => now()->subDays($days)])->save());

        $oldCustomers = $old('customers', 400);
        $freshCustomers = $old('customers', 100);
        $oldAuth = $old('auth', 400);
        $expiredAuth = $old('auth', 800);
        $expiredSecurity = $old('security', 731);

        $this->artisan('activity:prune')->assertSuccessful();

        expect(Activity::query()->whereKey([$oldCustomers->id, $expiredAuth->id, $expiredSecurity->id])->count())->toBe(0)
            ->and(Activity::query()->whereKey([$freshCustomers->id, $oldAuth->id])->count())->toBe(2);
    });
});
