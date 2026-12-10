<?php

use App\Enums\Cms\PageKind;
use App\Enums\Cms\PublishStatus;
use App\Models\Cms\PageTranslation;
use App\Models\User;
use App\Site\Publishing\Events\ScheduledPublishFailed;
use App\Site\Publishing\PublishingService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Tests\Feature\Cms\CmsFixtures;

it('registers the scheduled-publish command to run every minute without overlap', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($event): bool => str_contains((string) $event->command, 'site:publish-scheduled'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('* * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('publishes due scheduled content when the command runs and leaves future content alone', function () {
    $due = CmsFixtures::page(PageKind::About, ['tr' => 'hakkimizda'], published: false);
    $later = CmsFixtures::page(PageKind::Standard, ['tr' => 'sonra'], published: false);

    app(PublishingService::class)->publish($due, 'tr', now()->addHour());
    app(PublishingService::class)->publish($later, 'tr', now()->addDays(2));

    $this->travel(2)->hours();
    $this->artisan('site:publish-scheduled')->assertSuccessful();

    expect(PageTranslation::query()->where('page_id', $due->getKey())->sole()->status)->toBe(PublishStatus::Published)
        ->and(PageTranslation::query()->where('page_id', $later->getKey())->sole()->status)->toBe(PublishStatus::Scheduled);

    $this->get('/hakkimizda/')->assertOk();
    $this->get('/sonra/')->assertNotFound();
});

it('notifies publishers once when a scheduled publish fails and exits with a failure code', function () {
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'bozuk'], published: false);
    app(PublishingService::class)->publish($page, 'tr', now()->addHour());

    // Başlığı boşaltmak yayın kapısını bozar: zamanı gelen yayın başarısız olur.
    PageTranslation::query()->where('page_id', $page->getKey())->update(['title' => '']);

    $publisher = User::factory()->editor()->create(['is_active' => true]);

    $this->travel(2)->hours();
    $this->artisan('site:publish-scheduled')->assertFailed();
    $this->artisan('site:publish-scheduled')->assertFailed();

    expect(PageTranslation::query()->where('page_id', $page->getKey())->sole()->status)->toBe(PublishStatus::Scheduled)
        ->and($publisher->notifications()->count())->toBe(1);
});

it('dispatches the failure event with the reason', function () {
    Event::fake([ScheduledPublishFailed::class]);

    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'bozuk2'], published: false);
    app(PublishingService::class)->publish($page, 'tr', now()->addHour());
    PageTranslation::query()->where('page_id', $page->getKey())->update(['title' => '']);

    $this->travel(2)->hours();
    $this->artisan('site:publish-scheduled');

    Event::assertDispatched(
        ScheduledPublishFailed::class,
        fn (ScheduledPublishFailed $event): bool => $event->translation->is(PageTranslation::query()->where('page_id', $page->getKey())->sole()) && trim($event->reason) !== '',
    );
});
