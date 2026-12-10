<?php

use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\PwaSettings;
use App\Settings\SeoSettings;
use App\Support\Security\SudoMode;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Cache::flush();
});

describe('window', function () {
    it('opens with the right password and closes after ten minutes', function () {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        expect(SudoMode::isActive())->toBeFalse()
            ->and(SudoMode::confirm($user, 'password'))->toBeTrue()
            ->and(SudoMode::isActive())->toBeTrue();

        $this->travel(9)->minutes();
        expect(SudoMode::isActive())->toBeTrue();

        $this->travel(2)->minutes();
        expect(SudoMode::isActive())->toBeFalse();
    });

    it('rejects a wrong password, logs the failure and never logs the password', function () {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);

        expect(SudoMode::confirm($user, 'yanlis-parola-123'))->toBeFalse()
            ->and(SudoMode::isActive())->toBeFalse();

        $entry = Activity::query()->where('log_name', 'security')->where('description', 'sudo_failed')->first();

        expect($entry)->not->toBeNull()
            ->and(json_encode($entry->toArray()))->not->toContain('yanlis-parola-123');
    });

    it('throttles repeated wrong passwords even for the right one afterwards', function () {
        $user = User::factory()->admin()->create();
        $this->actingAs($user);
        RateLimiter::clear('sudo:'.$user->id);

        foreach (range(1, 5) as $ignored) {
            SudoMode::confirm($user, 'yanlis');
        }

        expect(SudoMode::confirm($user, 'password'))->toBeFalse();
    });

    it('refuses a server call that skips the modal', function () {
        $this->actingAs(User::factory()->admin()->create());

        expect(fn () => SudoMode::require())->toThrow(AuthorizationException::class);
    });
});

describe('critical settings', function () {
    it('asks for the password before a critical seo field is saved and saves after confirmation', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSeoSettings::class)
            ->set('data.noindex_site', true)
            ->call('save')
            ->assertActionMounted('confirmSudo')
            ->fillForm(['sudo_password' => 'password'])
            ->callMountedAction();

        expect(app(SeoSettings::class)->noindex_site)->toBeTrue();
    });

    it('does not save the critical field with a wrong password', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSeoSettings::class)
            ->set('data.noindex_site', true)
            ->call('save')
            ->fillForm(['sudo_password' => 'yanlis'])
            ->callMountedAction();

        expect(app(SeoSettings::class)->noindex_site)->toBeFalse();
    });

    it('does not ask for the password when only a non-critical field changes', function () {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageSeoSettings::class)
            ->set('data.title_separator', '·')
            ->call('save')
            ->assertActionNotMounted();

        expect(app(SeoSettings::class)->title_separator)->toBe('·');
    });

    it('protects the assetlinks package name of the pwa settings the same way', function () {
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(ManagePwaSettings::class)
            ->set('data.twa_package_name', 'tld.company.app')
            ->call('save')
            ->assertActionMounted('confirmSudo');

        expect(app(PwaSettings::class)->twa_package_name)->not->toBe('tld.company.app');
    });

    it('protects the pwa kill switch behind the password too', function () {
        $this->actingAs(User::factory()->owner()->create());
        $before = app(PwaSettings::class)->site_enabled;

        Livewire::test(ManagePwaSettings::class)
            ->set('data.site_enabled', ! $before)
            ->call('save')
            ->assertActionMounted('confirmSudo');

        expect(app(PwaSettings::class)->site_enabled)->toBe($before);
    });

    it('keeps the retry method locked against the client', function () {
        $this->actingAs(User::factory()->owner()->create());

        expect(fn () => Livewire::test(ManageSeoSettings::class)->set('sudoRetry', 'mount'))
            ->toThrow('Cannot update locked property');
    });

    it('requires the password for critical geo files but not for a normal one', function () {
        $this->actingAs(User::factory()->owner()->create());
        $robots = SeoTextFile::query()->where('path', 'robots.txt')->firstOrFail();
        $llms = SeoTextFile::query()->where('path', 'llms.txt')->firstOrFail();

        $page = Livewire::test(ManageGeoFiles::class)
            ->fillForm(['file_id' => $robots->id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_before' => '# yeni'])
            ->call('save')
            ->assertActionMounted('confirmSudo');

        expect($robots->refresh()->content_before)->not->toBe('# yeni');

        $page->fillForm(['sudo_password' => 'password'])
            ->callMountedAction();
        expect($robots->refresh()->content_before)->toBe('# yeni');

        // Normal dosya: pencere kapansa da parola istenmez.
        session()->forget('sudo_confirmed_at');

        Livewire::test(ManageGeoFiles::class)
            ->fillForm(['file_id' => $llms->id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_after' => 'Not'])
            ->call('save')
            ->assertActionNotMounted();

        expect($llms->refresh()->content_after)->toBe('Not');
    });
});
