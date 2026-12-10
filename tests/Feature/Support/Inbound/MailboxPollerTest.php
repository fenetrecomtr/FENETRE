<?php

use App\Enums\Support\InboundOutcome;
use App\Jobs\Support\PollMailbox;
use App\Models\Support\InboundEmail;
use App\Models\Support\SupportMailbox;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use App\Services\Support\Inbound\ImapMailboxReader;
use App\Services\Support\Inbound\MailboxPoller;
use App\Services\Support\Inbound\MailboxReader;
use App\Services\Support\Inbound\RawMailboxMessage;
use App\Services\Support\Inbound\UidValidityTracker;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\SupportTestHelpers;
use Webklex\PHPIMAP\Connection\Protocols\ImapProtocol;
use Webklex\PHPIMAP\Connection\Protocols\Response;

/** Sunucuya bağlanmayan okuyucu: UID'leri sırayla verir ve istenen `afterUid`'yi kaydeder. */
function fakeReader(array $messages, ?Throwable $failure = null): object
{
    $reader = new class($messages, $failure) implements MailboxReader
    {
        public array $requestedAfter = [];

        public function __construct(private array $messages, private ?Throwable $failure) {}

        public function fetchNew(SupportMailbox $mailbox, int $afterUid, int $limit): array
        {
            $this->requestedAfter[] = $afterUid;

            if ($this->failure !== null) {
                throw $this->failure;
            }

            return array_values(array_filter($this->messages, fn (RawMailboxMessage $m): bool => $m->uid > $afterUid));
        }
    };

    app()->instance(MailboxReader::class, $reader);

    return $reader;
}

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    SupportTestHelpers::recordNotifications();
    $this->mailbox = Mail::mailbox();
});

it('polls new messages, advances last_uid and resumes from it', function () {
    $reader = fakeReader([
        new RawMailboxMessage(7, Mail::fixture('plain_new_ticket.eml')),
        new RawMailboxMessage(9, Mail::fixture('html_only.eml')),
    ]);

    Artisan::call('support:poll-mailboxes', ['--sync' => true]);

    expect(Ticket::query()->count())->toBe(2)
        ->and($this->mailbox->refresh()->last_uid)->toBe('9')
        ->and($this->mailbox->last_polled_at)->not->toBeNull()
        ->and($this->mailbox->consecutive_failures)->toBe(0);

    Artisan::call('support:poll-mailboxes', ['--sync' => true]);

    expect($reader->requestedAfter)->toBe([0, 9])->and(Ticket::query()->count())->toBe(2);
});

it('does not let a poison message block the mailbox', function () {
    fakeReader([
        new RawMailboxMessage(1, 'garbage'),
        new RawMailboxMessage(2, Mail::fixture('plain_new_ticket.eml')),
    ]);

    app(MailboxPoller::class)->poll($this->mailbox);

    expect(InboundEmail::query()->where('outcome', InboundOutcome::Failed->value)->count())->toBe(1)
        ->and(Ticket::query()->count())->toBe(1)
        ->and($this->mailbox->refresh()->last_uid)->toBe('2');
});

it('records read failures and deactivates the mailbox after repeated ones', function () {
    config(['support.inbound.poll.max_failures' => 3]);
    fakeReader([], MailboxReadFailed::because('ConnectionFailedException'));
    $poller = app(MailboxPoller::class);

    $poller->poll($this->mailbox);
    expect($this->mailbox->refresh()->is_active)->toBeTrue()->and($this->mailbox->consecutive_failures)->toBe(1)
        ->and($this->mailbox->last_error)->toBe('ConnectionFailedException');

    $poller->poll($this->mailbox);
    $poller->poll($this->mailbox);

    expect($this->mailbox->refresh()->is_active)->toBeFalse();
});

it('notifies mailbox managers when a mailbox is deactivated, once', function () {
    config(['support.inbound.poll.max_failures' => 1]);
    $owner = User::factory()->owner()->create();
    $viewer = User::factory()->viewer()->create();
    fakeReader([], MailboxReadFailed::because('ConnectionFailedException'));

    app(MailboxPoller::class)->poll($this->mailbox);
    $this->mailbox->forceFill(['is_active' => true, 'consecutive_failures' => 0])->save();
    app(MailboxPoller::class)->poll($this->mailbox);

    expect($owner->notifications()->count())->toBe(1)
        ->and($owner->notifications()->first()->data['title'])->toBe(__('support_inbound.alerts.mailbox_disabled.title', [], $owner->locale))
        ->and($viewer->notifications()->count())->toBe(0);
});

it('resets the read checkpoint and warns when the IMAP UIDVALIDITY changes', function () {
    $owner = User::factory()->owner()->create();
    $tracker = app(UidValidityTracker::class);
    $this->mailbox->forceFill(['last_uid' => '120'])->save();

    // İlk görülen değer yalnız kaydedilir.
    expect($tracker->reconcile($this->mailbox, '1700000000', 120))->toBe(120)
        ->and($this->mailbox->refresh()->uid_validity)->toBe('1700000000')
        ->and($this->mailbox->last_uid)->toBe('120')
        ->and($tracker->reconcile($this->mailbox, '1700000000', 120))->toBe(120);

    // Değer değişti: baştan okunur, izleme noktası silinir, yönetici uyarılır.
    expect($tracker->reconcile($this->mailbox, '1800000000', 120))->toBe(0)
        ->and($this->mailbox->refresh()->last_uid)->toBeNull()
        ->and($this->mailbox->uid_validity)->toBe('1800000000')
        ->and($owner->notifications()->count())->toBe(1);
});

it('skips a mailbox that is already being polled', function () {
    fakeReader([new RawMailboxMessage(1, Mail::fixture('plain_new_ticket.eml'))]);
    $lock = Cache::lock('support:poll-mailbox:'.$this->mailbox->getKey(), 30);
    $lock->get();

    expect(app(MailboxPoller::class)->poll($this->mailbox))->toBe(0)
        ->and(Ticket::query()->count())->toBe(0);

    $lock->release();
});

it('does nothing when IMAP is disabled or the mailbox is inactive', function () {
    fakeReader([new RawMailboxMessage(1, Mail::fixture('plain_new_ticket.eml'))]);

    config(['support.inbound.imap_enabled' => false]);
    Artisan::call('support:poll-mailboxes', ['--sync' => true]);
    expect(Ticket::query()->count())->toBe(0);

    config(['support.inbound.imap_enabled' => true]);
    $this->mailbox->forceFill(['is_active' => false])->save();
    Artisan::call('support:poll-mailboxes', ['--sync' => true]);
    expect(Ticket::query()->count())->toBe(0);
});

it('queues one job per active IMAP mailbox without --sync', function () {
    Queue::fake();

    Artisan::call('support:poll-mailboxes');

    Queue::assertPushed(PollMailbox::class, 1);
});

it('records a message that exceeds the size limit without downloading it and still advances last_uid', function () {
    fakeReader([
        new RawMailboxMessage(3, '', config('support.inbound.max_raw_bytes') + 1),
        new RawMailboxMessage(4, Mail::fixture('plain_new_ticket.eml')),
    ]);

    expect(app(MailboxPoller::class)->poll($this->mailbox))->toBe(2);

    expect(InboundEmail::query()->where('outcome', InboundOutcome::Failed)->where('error', 'message_too_large')->count())->toBe(1)
        ->and(Ticket::query()->count())->toBe(1)
        ->and($this->mailbox->refresh()->last_uid)->toBe('4');
});

it('asks the IMAP server for sizes first, skips oversized bodies and respects the batch byte budget', function () {
    config(['support.inbound.max_raw_bytes' => 100, 'support.inbound.poll.batch_max_bytes' => 150]);

    $protocol = Mockery::mock(ImapProtocol::class);
    $protocol->shouldReceive('sizes')->once()->with([1, 2, 3, 4])->andReturn((new Response(0))->setResult([1 => 40, 2 => 5000, 3 => 90, 4 => 60]));
    // Yalnız 1 ve 3 indirilir: 2 sınırı aşar (indirilmez), 4 ise bütçeyi (40 + 90 + 60 > 150) taşırdığı için sonraya kalır.
    $protocol->shouldReceive('fetch')->with(['RFC822'], 1)->once()->andReturn((new Response(0))->setResult(str_repeat('a', 40)));
    $protocol->shouldReceive('fetch')->with(['RFC822'], 3)->once()->andReturn((new Response(0))->setResult(str_repeat('c', 90)));

    $download = new ReflectionMethod(ImapMailboxReader::class, 'download');
    $messages = $download->invoke(new ImapMailboxReader(app(UidValidityTracker::class)), $protocol, [1, 2, 3, 4]);

    expect(array_map(fn (RawMailboxMessage $m): int => $m->uid, $messages))->toBe([1, 2, 3])
        ->and($messages[1]->oversizedBytes)->toBe(5000)->and($messages[1]->raw)->toBe('')
        ->and($messages[2]->oversizedBytes)->toBeNull();
});
