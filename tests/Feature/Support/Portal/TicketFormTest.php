<?php

use App\Enums\Support\DeflectionEvent;
use App\Livewire\Support\LookupForm;
use App\Livewire\Support\TicketForm;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\SiteRoute;
use App\Models\Support\BlockedSender;
use App\Models\Support\Deflection;
use App\Models\Support\Ticket;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    // Ekler gerçek diske yazılmaz; geliştirme dosyalarıyla çakışma olmaz.
    Storage::fake(config('support.disk'));
    SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    Carbon::setTestNow('2026-12-07 07:00:00');
});

afterEach(fn () => Carbon::setTestNow());

/** Yayımlanmış, adresi olan yardım makalesi üretir. */
function publishedArticle(string $title, string $locale = 'tr', string $excerpt = 'Çözüm adımları.'): Post
{
    $post = Post::factory()->create();
    PostTranslation::factory()->published()->locale($locale)->create(['post_id' => $post->getKey(), 'title' => $title, 'slug' => str($title)->slug()->toString(), 'excerpt' => $excerpt]);
    (new SiteRoute)->fill(['locale' => $locale, 'path' => 'blog/'.str($title)->slug(), 'routable_type' => $post->getMorphClass(), 'routable_id' => $post->getKey(), 'is_current' => true])->save();

    return $post;
}

/** Formu doldurup "yeterince bekleyerek" gönderir. */
function fillAndSubmit($component, array $values = [], int $waitSeconds = 10)
{
    $component->set([
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'subject' => 'Lisans etkinleştirme hatası',
        'body' => 'Etkinleştirme sırasında hata alıyorum, yardımcı olur musunuz?',
        'consent' => true,
        ...$values,
    ]);

    Carbon::setTestNow(now()->addSeconds($waitSeconds));

    return $component->call('submit');
}

it('opens a web form ticket and redirects to the confirmation page', function () {
    $component = fillAndSubmit(Livewire::test(TicketForm::class));

    $ticket = Ticket::query()->sole();

    $component->assertHasNoErrors()->assertRedirect(route('support.portal.received', ['ref' => $ticket->public_id]));
    expect($ticket->channel->value)->toBe('web_form')
        ->and($ticket->requester_email)->toBe('ada@example.com')
        ->and($ticket->requester_locale)->toBe('tr')
        ->and($ticket->messages()->count())->toBe(1);
});

it('answers the confirmation address without personal data', function () {
    fillAndSubmit(Livewire::test(TicketForm::class));
    $ticket = Ticket::query()->sole();

    $this->get(route('support.portal.received', ['ref' => $ticket->public_id]))
        ->assertOk()
        ->assertDontSee('ada@example.com');

    $this->get(route('support.portal.received', ['ref' => 'bogus']))->assertOk();
});

it('validates required fields and the consent checkbox', function () {
    Livewire::test(TicketForm::class)
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'subject', 'body', 'consent']);

    expect(Ticket::query()->count())->toBe(0);
});

it('drops honeypot submissions silently without creating a ticket', function () {
    $component = fillAndSubmit(Livewire::test(TicketForm::class), ['website' => 'http://spam.example']);

    $component->assertRedirect(route('support.portal.received'));
    expect(Ticket::query()->count())->toBe(0);
});

it('rejects submissions that arrive faster than a human could type', function () {
    $component = fillAndSubmit(Livewire::test(TicketForm::class), waitSeconds: 0);

    $component->assertHasErrors('form');
    expect(Ticket::query()->count())->toBe(0);
});

it('limits submissions per IP address', function () {
    foreach (range(1, 5) as $i) {
        fillAndSubmit(Livewire::test(TicketForm::class), ['email' => "user{$i}@example.com"])->assertHasNoErrors();
    }

    fillAndSubmit(Livewire::test(TicketForm::class), ['email' => 'user6@example.com'])->assertHasErrors('form');

    expect(Ticket::query()->count())->toBe(5);
});

it('limits submissions per email address', function () {
    foreach (range(1, 3) as $i) {
        fillAndSubmit(Livewire::test(TicketForm::class), ['subject' => "Konu numarası {$i}"])->assertHasNoErrors();
    }

    fillAndSubmit(Livewire::test(TicketForm::class), ['subject' => 'Dördüncü konu'])->assertHasErrors('form');

    expect(Ticket::query()->count())->toBe(3);
});

it('does not create a second ticket when the same submission is sent twice', function () {
    $component = fillAndSubmit(Livewire::test(TicketForm::class));
    $component->call('submit');

    expect(Ticket::query()->count())->toBe(1);
});

it('treats blocked senders like successful ones without leaking the block', function () {
    (new BlockedSender)->fill(['type' => 'email', 'value' => 'ada@example.com'])->save();

    $component = fillAndSubmit(Livewire::test(TicketForm::class));

    $component->assertHasNoErrors()->assertRedirect(route('support.portal.received'));
    expect(Ticket::query()->count())->toBe(0);
});

it('flags spammy content but gives no hint to the sender', function () {
    $component = fillAndSubmit(Livewire::test(TicketForm::class), [
        'subject' => 'Casino bonus',
        'body' => 'Visit http://a.example http://b.example http://c.example http://d.example for casino and viagra',
    ]);

    $ticket = Ticket::query()->sole();
    expect($ticket->is_spam)->toBeTrue();
    $component->assertRedirect(route('support.portal.received'));
});

it('stores allowed attachments privately and rejects dangerous ones', function () {
    // Livewire geçici yükleme adı zamana bağlıdır; sabitlenmiş saat dosya adını bozar.
    Carbon::setTestNow();

    $component = Livewire::test(TicketForm::class)->set('attachments', [
        UploadedFile::fake()->createWithContent('rapor.txt', 'log satiri'),
        UploadedFile::fake()->createWithContent('kurulum.sh', '#!/bin/sh'),
    ]);

    fillAndSubmit($component);

    $message = Ticket::query()->sole()->messages()->first();
    expect($message->getMedia('attachments'))->toHaveCount(1)
        ->and($message->getFirstMedia('attachments')->file_name)->toBe('rapor.txt')
        ->and($message->getFirstMedia('attachments')->disk)->toBe(config('support.disk'));
});

it('drops unacceptable files from the temporary upload directory as soon as they are selected', function () {
    Carbon::setTestNow();

    $component = Livewire::test(TicketForm::class)->set('attachments', [
        UploadedFile::fake()->createWithContent('rapor.txt', 'log satiri'),
        UploadedFile::fake()->createWithContent('kurulum.sh', '#!/bin/sh'),
        UploadedFile::fake()->createWithContent('cift.php.jpg', 'x'),
    ]);

    expect($component->get('attachments'))->toHaveCount(1)
        ->and($component->get('attachments')[0]->getClientOriginalName())->toBe('rapor.txt');
    $component->assertHasErrors('attachments');
});

it('suggests published help articles and records the deflection events', function () {
    publishedArticle('Lisans etkinleştirme sorunları nasıl çözülür', excerpt: 'Etkinleştirme hatalarının çözümü.');

    $component = Livewire::test(TicketForm::class)->set('subject', 'Lisans etkinleştirme');

    expect($component->get('suggestions'))->toHaveCount(1)
        ->and(Deflection::query()->where('event', DeflectionEvent::Suggested->value)->count())->toBe(1);

    // Aynı makale aynı formda ikinci kez "gösterildi" olarak yazılmaz.
    $component->set('subject', 'Lisans etkinleştirme hatası');
    expect(Deflection::query()->where('event', DeflectionEvent::Suggested->value)->count())->toBe(1);

    fillAndSubmit($component, ['subject' => 'Lisans etkinleştirme hatası']);

    $ticket = Ticket::query()->sole();
    expect(Deflection::query()->where('event', DeflectionEvent::TicketCreatedAnyway->value)->where('ticket_id', $ticket->getKey())->count())->toBe(1);
});

it('records helpful and not helpful clicks only for shown articles', function () {
    $post = publishedArticle('Fatura nasıl indirilir');

    $component = Livewire::test(TicketForm::class)->set('subject', 'Fatura indirme')
        ->call('articleOpened', $post->getKey())
        ->call('articleOpened', 999999)
        ->call('articleDismissed', $post->getKey());

    expect(Deflection::query()->where('event', DeflectionEvent::Helpful->value)->count())->toBe(1)
        ->and(Deflection::query()->where('event', DeflectionEvent::NotHelpful->value)->count())->toBe(1)
        ->and($component->get('suggestions'))->toBe([]);
});

it('does not suggest draft articles or articles in other languages', function () {
    $post = Post::factory()->create();
    PostTranslation::factory()->locale('tr')->create(['post_id' => $post->getKey(), 'title' => 'Taslak makale lisans', 'slug' => 'taslak']);
    (new SiteRoute)->fill(['locale' => 'tr', 'path' => 'blog/taslak', 'routable_type' => $post->getMorphClass(), 'routable_id' => $post->getKey(), 'is_current' => true])->save();
    publishedArticle('License article', 'en');

    expect(Livewire::test(TicketForm::class)->set('subject', 'lisans license')->get('suggestions'))->toBe([]);
});

it('answers the lookup form identically for known and unknown addresses', function () {
    $known = Livewire::test(LookupForm::class)->set('email', 'ada@example.com');
    $unknown = Livewire::test(LookupForm::class)->set('email', 'nobody@example.com');

    Carbon::setTestNow(now()->addSeconds(10));

    expect($known->call('submit')->get('sent'))->toBeTrue()
        ->and($unknown->call('submit')->get('sent'))->toBeTrue();
});
