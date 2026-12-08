<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RevisionEvent;
use App\Models\Cms\Page;
use App\Models\Cms\PageTranslation;
use App\Models\Cms\Revision;
use App\Models\Cms\SiteRoute;
use App\Site\Exceptions\PublishingException;
use App\Site\Exceptions\SlugConflictException;
use App\Site\Exceptions\StaleContentException;
use App\Site\Publishing\Events\ContentPublished;
use App\Site\Publishing\Events\ContentUnpublished;
use App\Site\Publishing\Events\ScheduledPublishFailed;
use App\Site\Publishing\PublishingService;
use App\Site\Publishing\RevisionRecorder;
use App\Site\Publishing\ScheduledPublisher;
use App\Site\Publishing\SnapshotRestorer;
use App\Support\Seo\SeoEpoch;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Cms\CmsFixtures;

beforeEach(function () {
    $this->service = app(PublishingService::class);
    $this->page = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda', 'en' => 'about'], published: false);
});

it('publishes a language, records a revision, registers the route and bumps the seo epoch', function () {
    Event::fake([ContentPublished::class]);
    $epoch = SeoEpoch::current();

    $translation = $this->service->publish($this->page, 'tr');

    expect($translation->status)->toBe(PublishStatus::Published)
        ->and($translation->published_at)->not->toBeNull()
        ->and($translation->content_updated_at)->not->toBeNull()
        ->and($this->page->publishedLocales())->toBe(['tr'])
        ->and(SiteRoute::query()->where('is_current', true)->pluck('path', 'locale')->all())->toBe(['tr' => 'hakkimizda'])
        ->and(Revision::query()->where('event', RevisionEvent::Published->value)->count())->toBe(1)
        ->and(SeoEpoch::current())->toBeGreaterThan($epoch);

    Event::assertDispatched(ContentPublished::class, fn (ContentPublished $event): bool => $event->locale === 'tr');
});

it('keeps the first publish time on republish', function () {
    $first = $this->service->publish($this->page, 'tr');
    $at = $first->published_at;

    $this->travel(1)->hour();
    $again = $this->service->publish($this->page, 'tr');

    expect($again->published_at->equalTo($at))->toBeTrue()
        ->and($again->content_updated_at->greaterThan($at))->toBeTrue();
});

it('refuses to publish without a title, a valid slug or valid blocks', function () {
    $translation = $this->page->translationFor('tr');
    $translation->update(['title' => ' ']);
    expect(fn () => $this->service->publish($this->page, 'tr'))->toThrow(PublishingException::class);

    $translation->update(['title' => 'Başlık', 'slug' => 'Bad Slug']);
    expect(fn () => $this->service->publish($this->page, 'tr'))->toThrow(PublishingException::class);

    $translation->update(['slug' => 'ok', 'blocks' => [['type' => 'nope', 'data' => []]]]);
    try {
        $this->service->publish($this->page, 'tr');
        $this->fail('PublishingException bekleniyordu.');
    } catch (PublishingException $exception) {
        expect($exception->reasons)->toHaveCount(1);
    }

    expect($this->page->publishedLocales())->toBe([]);
});

it('stores normalized, sanitized blocks on publish', function () {
    $this->page->translationFor('tr')->update(['blocks' => [
        ['type' => 'rich_text', 'data' => ['body' => '<p onclick="x()">Merhaba<script>alert(1)</script></p>']],
    ]]);

    $translation = $this->service->publish($this->page, 'tr');
    $body = $translation->refresh()->blocks[0]['data']['body'];

    expect($body)->toContain('Merhaba')->not->toContain('script')->not->toContain('onclick');
});

it('refuses a missing translation and unavailable content', function () {
    expect(fn () => $this->service->publish($this->page, 'fr'))->toThrow(PublishingException::class);

    $plain = CmsFixtures::page(PageKind::Standard, ['tr' => 'serbest'], published: false);
    $plain->delete();

    expect(fn () => $this->service->publish($plain, 'tr'))->toThrow(PublishingException::class);
});

it('detects stale edits by lock version and publishes nothing', function () {
    $translation = $this->page->translationFor('tr');
    $seen = $translation->lock_version;
    $translation->update(['summary' => 'başkası değiştirdi']);

    expect(fn () => $this->service->publish($this->page, 'tr', expectedLockVersion: $seen))->toThrow(StaleContentException::class)
        ->and($this->page->publishedLocales())->toBe([]);
});

it('rolls back everything when the path conflicts', function () {
    CmsFixtures::page(PageKind::Standard, ['tr' => 'hakkimizda']);

    expect(fn () => $this->service->publish($this->page, 'tr'))->toThrow(SlugConflictException::class)
        ->and($this->page->statusIn('tr'))->toBe(PublishStatus::Draft)
        ->and(Revision::query()->count())->toBe(0);
});

it('schedules content and publishes it when due', function () {
    Event::fake([ContentUnpublished::class]);

    $translation = $this->service->publish($this->page, 'tr', now()->addHour());

    expect($translation->status)->toBe(PublishStatus::Scheduled)
        ->and($this->page->publishedLocales())->toBe([])
        ->and(Revision::query()->first()->event)->toBe(RevisionEvent::Scheduled);

    expect(app(ScheduledPublisher::class)->run())->toBe(['published' => 0, 'failed' => 0]);

    $this->travel(2)->hours();
    $result = app(ScheduledPublisher::class)->run();
    $live = $this->page->translationFor('tr');

    expect($result)->toBe(['published' => 1, 'failed' => 0])
        ->and($live->status)->toBe(PublishStatus::Published)
        ->and($live->scheduled_at)->toBeNull()
        ->and($live->published_at->between(now()->subHours(2), now()->subMinutes(30)))->toBeTrue()
        ->and($this->page->publishedLocales())->toBe(['tr'])
        ->and(app(ScheduledPublisher::class)->run()['published'])->toBe(0);
});

it('reports a failed scheduled publish without stopping the run', function () {
    Event::fake([ScheduledPublishFailed::class]);
    $this->service->publish($this->page, 'tr', now()->addHour());
    $other = CmsFixtures::page(PageKind::Standard, ['tr' => 'baska'], published: false);
    $this->service->publish($other, 'tr', now()->addHour());

    $this->page->translationFor('tr')->update(['title' => '']);
    $this->travel(2)->hours();

    $result = app(ScheduledPublisher::class)->run();

    expect($result)->toBe(['published' => 1, 'failed' => 1]);
    Event::assertDispatched(ScheduledPublishFailed::class);
});

it('unpublishes to draft and archives', function () {
    $this->service->publish($this->page, 'tr');
    $this->service->publish($this->page, 'en');

    $this->service->unpublish($this->page, 'tr');
    $this->service->archive($this->page, 'en');

    expect($this->page->statusIn('tr'))->toBe(PublishStatus::Draft)
        ->and($this->page->statusIn('en'))->toBe(PublishStatus::Archived)
        ->and($this->page->publishedLocales())->toBe([])
        ->and(Revision::query()->where('event', RevisionEvent::Unpublished->value)->count())->toBe(2)
        ->and(Revision::query()->where('note', 'archived')->count())->toBe(1);
});

it('numbers revisions per content and language without gaps and prunes old ones but keeps published', function () {
    config(['site.revisions_keep' => 3]);
    $this->service->publish($this->page, 'tr');
    $translation = $this->page->translationFor('tr');

    foreach (range(1, 6) as $i) {
        $translation->update(['summary' => "v{$i}"]);
        app(RevisionRecorder::class)->record($this->page, $translation->refresh(), RevisionEvent::Saved);
    }

    $numbers = Revision::query()->where('locale', 'tr')->orderBy('number')->pluck('number')->all();

    expect($numbers)->toBe([1, 5, 6, 7])
        ->and(Revision::query()->where('number', 1)->value('event'))->toBe(RevisionEvent::Published);
});

it('restores a revision into the language row, seo included, and records the restore', function () {
    $translation = $this->page->translationFor('tr');
    $translation->update(['title' => 'Birinci', 'summary' => 'ilk']);
    $this->page->seo()->create(['locale' => 'tr', 'title' => 'SEO bir']);
    $this->service->publish($this->page, 'tr');
    $first = Revision::query()->latest('number')->first();

    $translation->refresh()->update(['title' => 'İkinci', 'summary' => 'son']);
    $this->page->seo()->where('locale', 'tr')->update(['title' => 'SEO iki']);

    $restored = app(SnapshotRestorer::class)->restore($first);

    expect($restored->title)->toBe('Birinci')->and($restored->summary)->toBe('ilk')
        ->and($this->page->seo()->where('locale', 'tr')->value('title'))->toBe('SEO bir')
        ->and($restored->status)->toBe(PublishStatus::Published)
        ->and(Revision::query()->latest('number')->first()->event)->toBe(RevisionEvent::Restored);
});

it('re-registers routes when a restore changes the slug of live content', function () {
    $this->service->publish($this->page, 'tr');
    $first = Revision::query()->first();
    $this->page->translationFor('tr')->update(['slug' => 'yeni-adres']);

    app(SnapshotRestorer::class)->restore($first);

    expect(SiteRoute::query()->where('is_current', true)->value('path'))->toBe('hakkimizda');
});

it('does not touch other languages', function () {
    $this->service->publish($this->page, 'tr');

    expect(Page::query()->find($this->page->getKey())->statusIn('en'))->toBe(PublishStatus::Draft)
        ->and(PageTranslation::query()->where('locale', 'en')->value('lock_version'))->toBe(1);
});
