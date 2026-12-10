<?php

use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManageSeoSettings;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\SeoSettings;
use App\Support\Panel\PanelPath;
use App\Support\Seo\TrustedHosts;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

afterEach(fn () => Request::setTrustedHosts([]));

it('adds X-Robots-Tag noindex to the panel and the api but not to public files', function () {
    $this->get('/admin/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->getJson('/api/anything')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/robots.txt')->assertHeaderMissing('X-Robots-Tag');
    // Site kabuğunun sistem 404'ü kendi başına noindex taşır; panel yolu dışındaki adresler başlığı ara katmandan almaz.
    $this->get('/administrator')->assertNotFound();
});

it('follows the configured panel path for the noindex header', function () {
    expect(config('seo.disallowed_paths'))->not->toContain('/admin');

    $this->get('/admin')->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    // Panel yolu değişince başlık kuralı da yeni yolu izler, eskisini bırakır.
    Filament::getPanel('admin')->path('yonetim');

    expect(PanelPath::matches(Request::create('/yonetim/login')))->toBeTrue()
        ->and(PanelPath::matches(Request::create('/admin/login')))->toBeFalse();
});

describe('trusted hosts', function () {
    it('trusts the application url, the site address and local hosts in testing only', function () {
        config(['app.url' => 'https://app.example.test']);
        $general = app(GeneralSettings::class);
        $general->site_url = 'https://www.site.example.test/';
        $general->save();

        $patterns = (new TrustedHosts)();
        $matches = fn (string $host): bool => collect($patterns)->contains(fn (string $pattern): bool => preg_match('{'.$pattern.'}i', $host) === 1);

        expect($matches('app.example.test'))->toBeTrue()
            ->and($matches('sub.app.example.test'))->toBeFalse()
            ->and($matches('www.site.example.test'))->toBeTrue()
            ->and($matches('site.example.test'))->toBeFalse()
            ->and($matches('a.www.site.example.test'))->toBeFalse()
            ->and($matches('localhost'))->toBeTrue()
            ->and($matches('evil.example'))->toBeFalse()
            ->and($matches('app.example.test.evil.example'))->toBeFalse();

        $this->app['env'] = 'production';

        expect(collect((new TrustedHosts)())->contains(fn (string $pattern): bool => str_contains($pattern, 'localhost')))->toBeFalse();
    });

    it('trusts extra host names only when they are listed explicitly', function () {
        config(['app.url' => 'https://www.app.example.test', 'site.trusted_host_aliases' => ' app.example.test, https://alias.example.test/ ,']);

        $patterns = (new TrustedHosts)();
        $matches = fn (string $host): bool => collect($patterns)->contains(fn (string $pattern): bool => preg_match('{'.$pattern.'}i', $host) === 1);

        expect($matches('app.example.test'))->toBeTrue()
            ->and($matches('alias.example.test'))->toBeTrue()
            ->and($matches('evil.app.example.test'))->toBeFalse()
            ->and($matches('xalias.example.test'))->toBeFalse();
    });

    it('answers 400 to an untrusted subdomain of the application host', function () {
        config(['app.url' => 'https://app.example.test']);
        Request::setTrustedHosts((new TrustedHosts)());

        $this->get('http://evil.app.example.test/admin/login')->assertStatus(400);
    });

    it('rejects a forged Host header once the trusted hosts are active', function () {
        Request::setTrustedHosts((new TrustedHosts)());

        $this->get('http://evil.example/admin/login')->assertStatus(400);
        $this->get('http://localhost/admin/login')->assertOk();
    });
});

describe('geo files page', function () {
    beforeEach(fn () => $this->actingAs(User::factory()->owner()->create()));

    it('denies inactive administrators', function () {
        auth()->user()->forceFill(['is_active' => false])->saveQuietly();

        expect(ManageGeoFiles::canAccess())->toBeFalse()->and(ManageSeoSettings::canAccess())->toBeFalse();
    });

    it('validates the server-rendered content and ignores a forged preview', function () {
        $id = SeoTextFile::where('path', 'ads.txt')->value('id');

        Livewire::test(ManageGeoFiles::class)
            ->fillForm(['file_id' => $id, 'mode' => 'manual', 'is_enabled' => true, 'content_before' => 'bozuk satir'])
            ->set('data.preview', "example.com, pub-1, DIRECT\n")
            ->call('save');

        expect(SeoTextFile::find($id)->is_enabled)->toBeFalse();
    });

    it('cannot be pointed at another file through the locked file id', function () {
        $component = Livewire::test(ManageGeoFiles::class);

        expect(fn () => $component->set('fileId', SeoTextFile::where('path', 'ads.txt')->value('id')))
            ->toThrow(CannotUpdateLockedPropertyException::class);
    });

    it('refuses to enable security.txt without a valid contact', function () {
        $settings = app(SeoSettings::class);
        $settings->security_expires = now()->addMonths(6)->toDateString();
        $settings->save();

        Livewire::test(ManageGeoFiles::class)
            ->fillForm(['file_id' => SeoTextFile::where('key', 'security')->value('id'), 'mode' => 'generated', 'is_enabled' => true])
            ->call('save');

        expect(SeoTextFile::where('key', 'security')->first()->is_enabled)->toBeFalse();
    });

    it('lets the ai crawler matrix reach robots.txt', function () {
        Livewire::test(ManageSeoSettings::class)
            ->fillForm(['ai_crawlers' => ['ClaudeBot' => 'disallow', 'PerplexityBot' => 'disallow']])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/robots.txt')->assertSee("User-agent: ClaudeBot\nUser-agent: PerplexityBot\nDisallow: /\n", false);
    });
});

it('rejects security contacts with unsafe schemes or line breaks', function (string $contact) {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageSeoSettings::class)
        ->fillForm(['security_contacts' => [$contact]])
        ->call('save')
        ->assertHasFormErrors(['security_contacts.0']);
})->with([
    'javascript scheme' => 'javascript:alert(1)',
    'plain http' => 'http://example.com/report',
    'line break' => "mailto:a@example.com\nPolicy: https://evil.example",
    'data scheme' => 'data:text/html,x',
    'free text that is not a phone number' => '2027-06-01T01:27',
]);

it('rejects a hex color with a trailing line break', function () {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ManageSeoSettings::class)
        ->fillForm(['theme_color' => "#aabbcc\n"])
        ->call('save')
        ->assertHasFormErrors(['theme_color']);
});

it('keeps identity fields of a text file out of mass assignment', function () {
    $file = SeoTextFile::where('path', 'humans.txt')->first();
    $file->fill(['path' => 'x.txt', 'content_type' => 'text/html', 'key' => 'custom', 'locale' => 'tr']);

    expect($file->isDirty())->toBeFalse();
});

it('collapses line breaks in generated llms and security files', function () {
    $settings = app(SeoSettings::class);
    $settings->security_contacts = ["mailto:a@example.com\nPolicy: https://evil.example", 'security@example.com'];
    $settings->security_expires = now()->addMonths(6)->toDateString();
    $settings->security_policy = "https://example.com/p\nHiring: https://evil.example";
    $settings->save();
    SeoTextFile::where('key', 'security')->first()->update(['is_enabled' => true]);

    $body = $this->get('/.well-known/security.txt')->getContent();

    expect($body)->not->toContain("\nPolicy: https://evil.example")
        ->and($body)->not->toContain("\nHiring: https://evil.example")
        ->and($body)->toContain('Contact: mailto:security@example.com');
});
