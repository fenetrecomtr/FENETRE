<?php

use App\Enums\Cms\PageKind;
use App\Models\Cms\Author;
use App\Models\Cms\CatalogProfile;
use App\Models\Cms\FaqGroup;
use App\Models\Cms\FaqItem;
use App\Models\Cms\FeatureGroup;
use App\Models\Cms\FeatureRow;
use App\Models\Cms\FormSubmission;
use App\Models\Cms\Menu;
use App\Models\Cms\MenuItem;
use App\Models\Cms\Page;
use App\Models\Cms\Post;
use App\Models\Cms\PostCategory;
use App\Models\Cms\Redirect;
use App\Models\Cms\Revision;
use App\Models\Cms\Screenshot;
use App\Models\Cms\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Cms\CmsFixtures;

it('lets the owner and admin manage pages but never delete system pages', function (string $role) {
    $user = User::factory()->{$role}()->create();
    $system = Page::factory()->system(PageKind::Home)->create();
    $plain = Page::factory()->create();

    expect(Gate::forUser($user)->allows('create', Page::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('publish', $plain))->toBeTrue()
        ->and(Gate::forUser($user)->allows('delete', $system))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', $plain))->toBeTrue();
})->with(['owner', 'admin']);

it('blocks deleting pages that still have live translations', function () {
    $owner = User::factory()->owner()->create();
    $live = CmsFixtures::page(PageKind::Standard, ['tr' => 'canli']);
    $draft = CmsFixtures::page(PageKind::Standard, ['tr' => 'taslak'], published: false);

    expect(Gate::forUser($owner)->allows('delete', $live))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('delete', $draft))->toBeTrue();
});

it('gives editors content rights and viewers read only access', function () {
    $editor = User::factory()->editor()->create();
    $viewer = User::factory()->viewer()->create();
    $page = Page::factory()->create();

    expect(Gate::forUser($editor)->allows('update', $page))->toBeTrue()
        ->and(Gate::forUser($editor)->allows('publish', $page))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('view', $page))->toBeTrue()
        ->and(Gate::forUser($viewer)->allows('update', $page))->toBeFalse()
        ->and(Gate::forUser($viewer)->allows('publish', $page))->toBeFalse();
});

it('denies support users any content write', function () {
    $support = User::factory()->support()->create();
    $page = Page::factory()->create();

    expect(Gate::forUser($support)->allows('publish', $page))->toBeFalse()
        ->and(Gate::forUser($support)->allows('update', $page))->toBeFalse()
        ->and(Gate::forUser($support)->allows('delete', $page))->toBeFalse();
});

it('denies inactive accounts any content access, owners included', function (string $role) {
    $inactive = User::factory()->{$role}()->inactive()->create();
    $page = Page::factory()->create();

    expect(Gate::forUser($inactive)->allows('view', $page))->toBeFalse()
        ->and(Gate::forUser($inactive)->allows('update', $page))->toBeFalse()
        ->and(Gate::forUser($inactive)->allows('publish', $page))->toBeFalse()
        ->and(Gate::forUser($inactive)->allows('delete', $page))->toBeFalse();
})->with(['owner', 'admin']);

it('keeps revisions append only for admins', function () {
    $user = User::factory()->admin()->create();

    expect(Gate::forUser($user)->allows('update', new Revision))->toBeFalse()
        ->and(Gate::forUser($user)->allows('delete', new Revision))->toBeFalse();
});

it('never lets anyone create form submissions by hand and force deletes only trashed ones', function () {
    $admin = User::factory()->admin()->create();
    $submission = FormSubmission::factory()->create();

    expect(Gate::forUser($admin)->allows('create', FormSubmission::class))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('forceDelete', $submission))->toBeFalse();

    $submission->delete();

    expect(Gate::forUser($admin)->allows('forceDelete', $submission))->toBeTrue();
});

it('resolves a policy for every cms model', function (string $model) {
    expect(Gate::getPolicyFor($model))->not->toBeNull();
})->with([
    Page::class, Post::class, PostCategory::class, Tag::class,
    Author::class, CatalogProfile::class, Menu::class, MenuItem::class,
    FaqGroup::class, FaqItem::class, FeatureGroup::class, FeatureRow::class,
    Screenshot::class, Redirect::class, FormSubmission::class, Revision::class,
]);
