<?php

use App\Enums\UserRole;
use App\Filament\Pages\Auth\EditProfile;
use App\Filament\Pages\ManageGeneralSettings;
use App\Filament\Pages\ManageGeoFiles;
use App\Filament\Pages\ManagePwaSettings;
use App\Filament\Pages\ManageSeoSettings;
use App\Filament\Pages\TranslationManager;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Models\Customer;
use App\Models\SeoTextFile;
use App\Models\User;
use App\Settings\PwaSettings;
use App\Settings\SeoSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * B-3 regresyonu (audit/w4-security.md): "is_active olan herkes tüm ayar sayfalarının yöneticisi" artık geçerli değil.
 * Her senaryo, arayüzün gizlediği eylemi sunucuya doğrudan göndererek de dener (arayüz gizlemesi güvenlik sayılmaz).
 */

beforeEach(fn () => Filament::setCurrentPanel('admin'));

function actingAsRole(UserRole $role): User
{
    $user = User::factory()->state(['role' => $role])->create();
    test()->actingAs($user);

    return $user;
}

it('forbids an active account without the permission from every settings page', function (UserRole $role, string $page) {
    actingAsRole($role);

    $this->get($page::getUrl())->assertForbidden();
})->with([[UserRole::Viewer], [UserRole::Support]])->with([
    [ManageGeneralSettings::class],
    [ManageSeoSettings::class],
    [ManageGeoFiles::class],
    [ManagePwaSettings::class],
    [TranslationManager::class],
]);

it('forbids the content editor from the general and pwa settings', function (string $page) {
    actingAsRole(UserRole::Editor);

    $this->get($page::getUrl())->assertForbidden();
})->with([[ManageGeneralSettings::class], [ManagePwaSettings::class]]);

it('opens the seo page to the editor but locks the critical fields on the client and the server', function () {
    actingAsRole(UserRole::Editor);

    Livewire::test(ManageSeoSettings::class)
        ->assertSuccessful()
        ->assertFormFieldDisabled('noindex_site')
        ->assertFormFieldEnabled('title_separator')
        // Kritik alanlar istemci tarafından zorla gönderilse bile ayara yazılmaz; kritik olmayan alan yazılır.
        ->set('data.noindex_site', true)
        ->set('data.security_contacts', ['mailto:saldirgan@example.com'])
        ->set('data.title_separator', '|')
        ->call('save')
        ->assertHasNoFormErrors();

    $settings = app(SeoSettings::class);

    expect($settings->noindex_site)->toBeFalse()
        ->and($settings->security_contacts)->not->toContain('mailto:saldirgan@example.com')
        ->and($settings->title_separator)->toBe('|');
});

it('lets the administrator change critical seo fields', function () {
    actingAsRole(UserRole::Admin);
    withSudo();

    Livewire::test(ManageSeoSettings::class)
        ->assertFormFieldEnabled('noindex_site')
        ->set('data.noindex_site', true)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SeoSettings::class)->noindex_site)->toBeTrue();
});

it('lets the administrator change the critical pwa fields', function () {
    actingAsRole(UserRole::Admin);
    withSudo();

    Livewire::test(ManagePwaSettings::class)
        ->assertFormFieldEnabled('site_enabled')
        ->assertFormFieldEnabled('twa_package_name')
        ->set('data.twa_package_name', 'tld.company.app')
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(PwaSettings::class)->twa_package_name)->toBe('tld.company.app');
});

it('rejects a save sent directly to the server after the role lost its access', function () {
    $user = actingAsRole(UserRole::Admin);

    $component = Livewire::test(ManageSeoSettings::class);

    // Oturum açıkken rol düşürüldü (örneğin veritabanından): sonraki doğrudan çağrı kabul edilmez
    // (Filament sayfa erişimini her istekte yeniden denetler) ve ayar değişmez.
    $user->forceFill(['role' => UserRole::Viewer])->saveQuietly();

    $component->set('data.noindex_site', true)->call('save')->assertNotFound();

    expect(app(SeoSettings::class)->noindex_site)->toBeFalse();
});

it('keeps robots.txt read-only for the editor but allows the non-critical files', function () {
    actingAsRole(UserRole::Editor);

    $robots = SeoTextFile::query()->where('path', 'robots.txt')->firstOrFail();
    $llms = SeoTextFile::query()->where('path', 'llms.txt')->firstOrFail();

    Livewire::test(ManageGeoFiles::class)
        ->assertFormFieldDisabled('content_before')
        ->set('data.content_before', '# ele geçirilmiş')
        ->call('save')
        ->assertForbidden();

    expect($robots->refresh()->content_before)->toBeNull();

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $llms->id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_after' => 'Editör notu'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($llms->refresh()->content_after)->toBe('Editör notu');
});

it('lets the administrator write the critical geo files', function () {
    actingAsRole(UserRole::Admin);
    withSudo();

    $robots = SeoTextFile::query()->where('path', 'robots.txt')->firstOrFail();

    Livewire::test(ManageGeoFiles::class)
        ->fillForm(['file_id' => $robots->id, 'mode' => 'generated_plus_manual', 'is_enabled' => true, 'content_before' => '# yönetici'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($robots->refresh()->content_before)->toBe('# yönetici');
});

it('lets the editor, who holds the manage permission, see the translation edit action', function () {
    actingAsRole(UserRole::Editor);

    Livewire::test(TranslationManager::class)
        ->assertSuccessful()
        ->searchTable('settings.general.title')
        ->assertTableActionVisible('edit', 'settings|general.title');
});

it('hides customer actions from roles without the permission and shows them to the others', function (UserRole $role, array $hidden, array $visible) {
    actingAsRole($role);

    $page = Livewire::test(ListCustomers::class)->assertSuccessful();

    foreach ($hidden as $action) {
        $page->assertActionHidden($action);
    }

    foreach ($visible as $action) {
        $page->assertActionVisible($action);
    }
})->with([
    'viewer' => [UserRole::Viewer, ['create', 'import', 'export'], []],
    'support' => [UserRole::Support, ['import'], ['create', 'export']],
    'admin' => [UserRole::Admin, [], ['create', 'import', 'export']],
]);

it('forbids creating or editing customers without the permission', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Örnek A.Ş.', 'locale' => 'tr']);

    actingAsRole(UserRole::Viewer);

    $this->get(CustomerResource::getUrl('index'))->assertSuccessful();
    $this->get(CustomerResource::getUrl('view', ['record' => $customer]))->assertSuccessful();
    $this->get(CustomerResource::getUrl('create'))->assertForbidden();
    $this->get(CustomerResource::getUrl('edit', ['record' => $customer]))->assertForbidden();
});

it('never lets the profile page change the role, even with a forged payload', function () {
    $user = actingAsRole(UserRole::Editor);

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Yeni Ad', 'email' => $user->email, 'locale' => 'tr'])
        ->set('data.role', 'owner')
        ->set('data.is_active', false)
        ->call('save');

    expect($user->refresh()->role)->toBe(UserRole::Editor)
        ->and($user->is_active)->toBeTrue()
        ->and($user->name)->toBe('Yeni Ad');
});
