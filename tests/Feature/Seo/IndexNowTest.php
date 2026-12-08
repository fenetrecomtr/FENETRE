<?php

use App\Enums\Cms\PageKind;
use App\Models\SeoTextFile;
use App\Settings\SeoSettings;
use App\Site\Publishing\PublishingService;
use App\Site\Seo\IndexNow\IndexNowKey;
use App\Site\Seo\IndexNow\SubmitIndexNowUrls;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Feature\Cms\CmsFixtures;

function enableIndexNow(bool $on = true): string
{
    $settings = app(SeoSettings::class);
    $settings->indexnow_enabled = $on;
    $settings->save();
    app(IndexNowKey::class)->sync();

    return (string) app(SeoSettings::class)->indexnow_key;
}

it('does nothing while disabled', function () {
    Queue::fake();
    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'a'], published: false);

    app(PublishingService::class)->publish($page, 'tr');

    Queue::assertNothingPushed();
});

it('generates a key once and serves the key file only while enabled', function () {
    $key = enableIndexNow();

    expect($key)->toMatch('/^[a-z0-9]{32}$/');
    $this->get("/{$key}.txt")->assertOk()->assertSee($key);

    expect(enableIndexNow())->toBe($key);

    enableIndexNow(false);
    $this->get("/{$key}.txt")->assertNotFound();
    expect(SeoTextFile::query()->where('path', "{$key}.txt")->count())->toBe(1);
});

it('batches published urls into one delayed job and posts them once with the key', function () {
    $key = enableIndexNow();
    Queue::fake();

    $a = CmsFixtures::page(PageKind::Standard, ['tr' => 'bir'], published: false);
    $b = CmsFixtures::page(PageKind::Standard, ['tr' => 'iki'], published: false);

    app(PublishingService::class)->publish($a, 'tr');
    app(PublishingService::class)->publish($b, 'tr');
    app(PublishingService::class)->publish($a, 'tr');

    Queue::assertPushed(SubmitIndexNowUrls::class, 1);

    Http::fake(['*' => Http::response('', 200)]);
    app()->call([new SubmitIndexNowUrls, 'handle']);

    Http::assertSentCount(1);
    Http::assertSent(function ($request) use ($key): bool {
        $body = $request->data();

        return $request->url() === config('seo.indexnow.endpoint')
            && $body['key'] === $key
            && str_ends_with($body['keyLocation'], "/{$key}.txt")
            && count($body['urlList']) === 2
            && str_ends_with($body['urlList'][0], '/bir/');
    });
});

it('puts urls back when the endpoint refuses them so a retry can resend', function () {
    enableIndexNow();
    Queue::fake();

    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'bir'], published: false);
    app(PublishingService::class)->publish($page, 'tr');

    Http::fake(['*' => Http::response('', 500)]);
    $job = new SubmitIndexNowUrls;
    $job->withFakeQueueInteractions();
    app()->call([$job, 'handle']);

    Http::fake(['*' => Http::response('', 202)]);
    app()->call([new SubmitIndexNowUrls, 'handle']);

    Http::assertSent(fn ($request): bool => count($request->data()['urlList']) === 1);
});

it('skips noindex sites and pages', function () {
    enableIndexNow();
    Queue::fake();

    $settings = app(SeoSettings::class);
    $settings->noindex_site = true;
    $settings->save();

    $page = CmsFixtures::page(PageKind::Standard, ['tr' => 'bir'], published: false);
    app(PublishingService::class)->publish($page, 'tr');

    Queue::assertNothingPushed();
});
