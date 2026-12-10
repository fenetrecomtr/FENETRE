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

    // Http::fake saplamaları birleştirir (ilk eşleşen kazanır): yanıt kodu değişkenle sırayla değiştirilir.
    $status = 500;
    Http::fake(function () use (&$status) {
        return Http::response('', $status);
    });

    $job = new SubmitIndexNowUrls;
    $job->withFakeQueueInteractions();
    app()->call([$job, 'handle']);

    $status = 202;
    app()->call([new SubmitIndexNowUrls, 'handle']);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request): bool => count($request->data()['urlList']) === 1);

    // Başarılı gönderimden sonra kuyruk boşalır: üçüncü çalıştırma yeni istek göndermez.
    $sent = Http::recorded()->count();
    app()->call([new SubmitIndexNowUrls, 'handle']);
    expect(Http::recorded()->count())->toBe($sent);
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

it('puts every unsent batch back when an earlier batch fails', function () {
    enableIndexNow();
    Queue::fake();
    config(['seo.indexnow.batch_limit' => 1]);

    foreach (['bir', 'iki', 'uc'] as $slug) {
        app(PublishingService::class)->publish(CmsFixtures::page(PageKind::Standard, ['tr' => $slug], published: false), 'tr');
    }

    // İlk istek reddedilir, sonrakiler kabul edilir.
    Http::fake(['*' => Http::sequence()->push('', 500)->push('', 202)->push('', 202)->push('', 202)]);
    $job = new SubmitIndexNowUrls;
    $job->withFakeQueueInteractions();
    app()->call([$job, 'handle']);
    app()->call([new SubmitIndexNowUrls, 'handle']);

    // 1 reddedilen + yeniden gönderilen üç adres: başarısız ilk parçadan sonraki parçalar kaybolmaz.
    Http::assertSentCount(4);
});
