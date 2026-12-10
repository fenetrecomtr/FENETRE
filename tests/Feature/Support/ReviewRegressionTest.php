<?php

use App\Enums\Support\TicketChannel;
use App\Livewire\Support\TicketForm;
use App\Models\Customer;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\Ticket;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Exceptions\TicketOperationRejected;
use App\Services\Support\Inbound\AttachmentGuard;
use App\Services\Support\Inbound\InboundAttachment;
use App\Services\Support\Inbound\InboundEmailProcessor;
use App\Services\Support\TicketMergeService;
use App\Services\Support\TicketService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Support\Inbound\InboundTestHelpers as Mail;
use Tests\Feature\Support\Portal\PortalTestHelpers;
use Tests\Feature\Support\SupportTestHelpers;

/* Bağımsız review (W6) sonrası düzeltmelerin regresyon testleri. */

beforeEach(function () {
    Storage::fake('support');
    Storage::fake('support_raw');
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->mailbox = Mail::mailbox($this->queue);
    $this->processor = app(InboundEmailProcessor::class);
});

// Sabitlenen saat test yarıda kesilse bile sonraki testlere sızmaz.
afterEach(fn () => Carbon::setTestNow());

function reviewReply(Ticket $ticket, string $from, string $extraHeader = ''): string
{
    return $extraHeader.Mail::fixture('reply_with_quote.eml', [
        'IN_REPLY_TO' => 'unknown-id@nowhere.example',
        'TICKET_NO' => $ticket->ticket_no,
        'FROM' => $from,
    ]);
}

it('does not accept a spoofed sender into an existing thread when DMARC failed', function () {
    $ticket = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'))->ticket;

    $raw = reviewReply($ticket, 'Deniz <deniz@customer.example.test>', "Authentication-Results: mx.example.test; dmarc=fail; spf=fail\r\n");
    $result = $this->processor->process($this->mailbox, $raw);

    expect($result->ticket->getKey())->not->toBe($ticket->getKey())
        ->and($ticket->refresh()->message_count)->toBe(1);
});

it('still accepts a legitimate reply when authentication passed', function () {
    $ticket = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'))->ticket;

    $raw = reviewReply($ticket, 'Deniz <deniz@customer.example.test>', "Authentication-Results: mx.example.test; dmarc=pass; spf=pass; dkim=pass\r\n");

    expect($this->processor->process($this->mailbox, $raw)->ticket->getKey())->toBe($ticket->getKey());
});

it('does not append customer replies to a deleted ticket', function () {
    $ticket = $this->processor->process($this->mailbox, Mail::fixture('plain_new_ticket.eml'))->ticket;
    $ticket->delete();

    $result = $this->processor->process($this->mailbox, reviewReply($ticket, 'Deniz <deniz@customer.example.test>'));

    expect($result->ticket->getKey())->not->toBe($ticket->getKey())
        ->and(Ticket::withTrashed()->find($ticket->getKey())->message_count)->toBe(1);
});

it('strips line breaks from subject and requester name so they cannot inject mail headers', function () {
    $ticket = app(TicketService::class)->open(new OpenTicketData(
        subject: "Help\r\nBcc: victim@example.test",
        body: 'Please help me with this issue.',
        requesterName: "Eve\r\nX-Evil: 1",
        requesterEmail: 'eve@example.test',
        channel: TicketChannel::WebForm,
    ));

    expect($ticket->subject)->not->toMatch('/[\r\n]/')->and($ticket->requester_name)->not->toMatch('/[\r\n]/');
});

it('refuses to merge tickets of different customers even when confirmed', function () {
    $one = Customer::query()->create(['type' => 'organization', 'name' => 'One', 'email' => 'one@example.test', 'locale' => 'tr']);
    $two = Customer::query()->create(['type' => 'organization', 'name' => 'Two', 'email' => 'two@example.test', 'locale' => 'tr']);
    $open = fn (Customer $customer, string $email): Ticket => app(TicketService::class)->open(new OpenTicketData(
        subject: 'Question', body: 'A question about the product.', requesterName: 'X', requesterEmail: $email,
        channel: TicketChannel::Email, customerId: $customer->getKey(),
    ));
    $agent = SupportTestHelpers::agentIn($this->queue);

    expect(fn () => app(TicketMergeService::class)->merge($open($one, 'a@example.test'), $open($two, 'b@example.test'), $agent, true))
        ->toThrow(TicketOperationRejected::class);
});

it('does not serve attachments of anonymized messages through the portal', function () {
    [$ticket, $raw] = PortalTestHelpers::ticketWithToken();
    $message = $ticket->messages()->first();
    $media = $message->addMediaFromString('%PDF-1.4 sample')->usingFileName('rapor.pdf')->toMediaCollection('attachments');

    // Önce çerezli oturum kurulur ve ekin açıldığı doğrulanır; anonimleştirme sonrası aynı oturum 404 almalıdır.
    PortalTestHelpers::follow($this, PortalTestHelpers::ticketUrl($ticket, $raw));
    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))->assertOk();

    DB::table('support_messages')->where('id', $message->getKey())->update(['redacted_at' => now()]);

    $this->get(route('support.portal.attachment', ['media' => $media->uuid]))->assertNotFound();
});

function zipBytes(array $entries): string
{
    $path = tempnam(sys_get_temp_dir(), 'ziptest');
    $zip = new ZipArchive;
    $zip->open($path, ZipArchive::OVERWRITE);

    foreach ($entries as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();
    $bytes = (string) file_get_contents($path);
    unlink($path);

    return $bytes;
}

it('inspects zip attachments for executables, path traversal and decompression bombs', function () {
    $guard = app(AttachmentGuard::class);
    $verdict = fn (string $bytes) => $guard->inspect(new InboundAttachment('a.zip', $bytes), 'a.zip');

    expect($verdict(zipBytes(['notes.txt' => 'hello world']))->isAccepted())->toBeTrue()
        ->and($verdict(zipBytes(['setup.exe' => 'hello']))->isAccepted())->toBeFalse()
        ->and($verdict(zipBytes(['../evil.txt' => 'hello']))->isAccepted())->toBeFalse()
        ->and($verdict(zipBytes(['zeros.txt' => str_repeat('0', 20_000_000)]))->isAccepted())->toBeFalse();
});

it('shows a friendly error instead of failing when no support queue is configured', function () {
    // Model koruması varsayılan kuyruğun pasifleştirilmesini engeller; yapılandırma kaybı toplu güncellemeyle benzetilir.
    SupportQueue::query()->whereKey($this->queue->getKey())->update(['is_active' => false]);
    Carbon::setTestNow(now());

    $component = Livewire::test(TicketForm::class);
    Carbon::setTestNow(now()->addSeconds(10));
    $component->set(['name' => 'Ada', 'email' => 'ada@example.com', 'subject' => 'Lisans hatası', 'body' => 'Etkinleştirme sırasında hata alıyorum.', 'consent' => true])
        ->call('submit')
        ->assertHasErrors('form');

    Carbon::setTestNow();
    expect(Ticket::query()->count())->toBe(0);
});

it('refuses to deactivate the default queue and the default SLA policy', function () {
    $this->queue->forceFill(['is_default' => true]);
    $policy = SupportSlaPolicy::query()->where('is_default', true)->firstOrFail();

    expect(fn () => $this->queue->forceFill(['is_active' => false])->save())->toThrow(DomainException::class)
        ->and(fn () => $policy->forceFill(['is_active' => false])->save())->toThrow(DomainException::class);
});
