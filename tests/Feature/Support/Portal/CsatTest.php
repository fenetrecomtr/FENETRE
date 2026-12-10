<?php

use App\Models\Support\CsatResponse;
use App\Services\Support\Portal\CsatService;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    [$this->ticket] = PortalTestHelpers::ticketWithToken();
    $this->csat = app(CsatService::class);
});

afterEach(fn () => Carbon::setTestNow());

it('issues one survey per resolution cycle and stores only the token digest', function () {
    $raw = $this->csat->issue($this->ticket);
    $survey = CsatResponse::query()->sole();

    expect($raw)->toMatch('/^[A-Za-z0-9_-]{64}$/')
        ->and($survey->token_hash)->toBe(hash('sha256', $raw))
        ->and($survey->cycle)->toBe(1)
        ->and($survey->queue_id)->toBe($this->queue->getKey());

    // Aynı döngüde cevaplanmamış anket yeniden istenirse yeni jeton verilir, satır çoğalmaz.
    $again = $this->csat->issue($this->ticket);
    expect($again)->not->toBe($raw)->and(CsatResponse::query()->count())->toBe(1)
        ->and($this->csat->find($raw))->toBeNull()
        ->and($this->csat->find($again))->not->toBeNull();
});

it('does not record a rating when the survey page is merely opened', function () {
    $raw = $this->csat->issue($this->ticket);

    $this->get(route('support.portal.csat', ['token' => $raw, 'rating' => 5]))->assertOk();

    expect(CsatResponse::query()->sole()->rating)->toBeNull();
});

it('records the rating once and ignores later submissions', function () {
    $raw = $this->csat->issue($this->ticket);

    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => 4, 'comment' => 'Hızlı çözüm'])
        ->assertRedirect(route('support.portal.csat', ['token' => $raw]));
    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => 1, 'comment' => 'Fikrim değişti']);

    $survey = CsatResponse::query()->sole();
    expect($survey->rating)->toBe(4)->and($survey->comment)->toBe('Hızlı çözüm')->and($survey->responded_at)->not->toBeNull();
});

it('validates the rating range', function (mixed $rating) {
    $raw = $this->csat->issue($this->ticket);

    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => $rating])->assertSessionHasErrors('rating');

    expect(CsatResponse::query()->sole()->rating)->toBeNull();
})->with([0, 6, -1, 'abc', null]);

it('rejects an expired survey', function () {
    $raw = $this->csat->issue($this->ticket);
    Carbon::setTestNow(now()->addDays(config('support.portal.csat_ttl_days'))->addHour());

    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => 5]);

    expect(CsatResponse::query()->sole()->rating)->toBeNull();
});

it('answers unknown tokens without revealing anything', function () {
    $this->post(route('support.portal.csat.store', ['token' => str_repeat('q', 64)]), ['rating' => 5])->assertRedirect();

    expect(CsatResponse::query()->count())->toBe(0);
});

it('rejects over-long comments and strips control characters from accepted ones', function () {
    $raw = $this->csat->issue($this->ticket);

    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => 3, 'comment' => str_repeat('x', 1001)])->assertSessionHasErrors('comment');

    $this->post(route('support.portal.csat.store', ['token' => $raw]), ['rating' => 3, 'comment' => "iyi\x00\x07 hizmet"]);
    expect(CsatResponse::query()->sole()->comment)->toBe('iyi hizmet');
});

it('snapshots agent and queue at the time of the survey', function () {
    $agent = SupportTestHelpers::agentIn($this->queue);
    app(TicketService::class)->assign($this->ticket, $agent);

    $this->csat->issue($this->ticket->refresh());

    expect(CsatResponse::query()->sole()->agent_id)->toBe($agent->getKey());
});

it('asks for a rating without naming the raw field, in every language', function (string $locale) {
    $raw = $this->csat->issue($this->ticket);

    $this->followingRedirects()
        ->post(route('support.portal.csat.store', ['token' => $raw]), [], ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee(__('site_support_status.support.csat.choose_rating', [], $locale))
        ->assertDontSee(__('validation.required', ['attribute' => 'rating'], $locale), false);

    expect(CsatResponse::query()->sole()->rating)->toBeNull();
})->with(['tr', 'en', 'de', 'fr', 'nl']);

it('says that the comment is optional only once and writes its limit in the local number format', function (string $locale, string $limit) {
    $raw = $this->csat->issue($this->ticket);

    $this->get(route('support.portal.csat', ['token' => $raw]), ['Accept-Language' => $locale])->assertOk()
        ->assertSee(__('site_support_status.support.csat.comment_help', ['max' => $limit], $locale));
})->with([['tr', '1.000'], ['en', '1,000'], ['de', '1.000'], ['fr', "1\u{202F}000"], ['nl', '1.000']]);
