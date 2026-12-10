<?php

use App\Auth\Permission;
use App\Filament\Pages\Cms\ManageSiteSettings;
use App\Filament\Resources\Cms\Authors\AuthorResource;
use App\Filament\Resources\Cms\Categories\PostCategoryResource;
use App\Filament\Resources\Cms\Faq\FaqGroupResource;
use App\Filament\Resources\Cms\Forms\FormSubmissionResource;
use App\Filament\Resources\Cms\Media\MediaResource;
use App\Filament\Resources\Cms\Pages\PageResource;
use App\Filament\Resources\Cms\Posts\PostResource;
use App\Filament\Resources\Cms\Redirects\RedirectResource;
use App\Filament\Resources\Cms\Screenshots\ScreenshotResource;
use App\Filament\Resources\Cms\Tags\TagResource;
use App\Models\User;

dataset('cms_resources', [
    'pages' => PageResource::class,
    'posts' => PostResource::class,
    'categories' => PostCategoryResource::class,
    'tags' => TagResource::class,
    'authors' => AuthorResource::class,
    'faq' => FaqGroupResource::class,
    'screenshots' => ScreenshotResource::class,
    'redirects' => RedirectResource::class,
    'forms' => FormSubmissionResource::class,
    'media' => MediaResource::class,
]);

it('opens every content list for owner and admin', function (string $resource, string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get($resource::getUrl('index'))->assertSuccessful();
})->with('cms_resources')->with(['owner', 'admin']);

it('lets editors manage content but not read form submissions', function (string $resource) {
    $this->actingAs(User::factory()->editor()->create());

    $this->get($resource::getUrl('index'))->assertSuccessful();
})->with(collect(['pages' => PageResource::class, 'posts' => PostResource::class, 'media' => MediaResource::class, 'redirects' => RedirectResource::class])->all());

it('keeps form submissions away from editors', function () {
    $this->actingAs(User::factory()->editor()->create());

    $this->get(FormSubmissionResource::getUrl('index'))->assertForbidden();
});

it('lets support staff read pages, posts and form submissions only', function (string $resource, bool $allowed) {
    $this->actingAs(User::factory()->support()->create());

    $response = $this->get($resource::getUrl('index'));
    $allowed ? $response->assertSuccessful() : $response->assertForbidden();
})->with([
    'pages' => [PageResource::class, true],
    'posts' => [PostResource::class, true],
    'forms' => [FormSubmissionResource::class, true],
    'redirects' => [RedirectResource::class, false],
    'faq' => [FaqGroupResource::class, false],
    'media' => [MediaResource::class, false],
]);

it('gives viewers read only access without create buttons', function () {
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(PageResource::getUrl('index'))->assertSuccessful();
    $this->get(PageResource::getUrl('create'))->assertForbidden();
});

it('lets editors view site settings but only administrators manage them', function () {
    $editor = User::factory()->editor()->create();
    $admin = User::factory()->admin()->create();

    expect($editor->hasPermission(Permission::SettingsSiteView))->toBeTrue()
        ->and($editor->hasPermission(Permission::SettingsSiteManage))->toBeFalse()
        ->and($admin->hasPermission(Permission::SettingsSiteManage))->toBeTrue();

    $this->actingAs($admin)->get(ManageSiteSettings::getUrl())->assertSuccessful();
    $this->actingAs(User::factory()->support()->create())->get(ManageSiteSettings::getUrl())->assertForbidden();
});

it('keeps form submissions behind their own permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    expect(FormSubmissionResource::canViewAny())->toBeFalse();
    $this->get(FormSubmissionResource::getUrl('index'))->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());

    expect(FormSubmissionResource::canViewAny())->toBeTrue();
});
