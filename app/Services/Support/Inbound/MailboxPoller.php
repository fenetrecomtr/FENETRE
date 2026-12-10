<?php

namespace App\Services\Support\Inbound;

use App\Enums\Support\MailboxDriver;
use App\Models\Support\SupportMailbox;
use App\Services\Support\Inbound\Exceptions\MailboxReadFailed;
use App\Services\Support\Notifications\SupportAdminAlerts;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * IMAP kutularını yoklar: kutu başına kilitli (üst üste binen çalıştırma yok), `last_uid`'den devam eder, iletileri
 * `InboundEmailProcessor`'a verir. Ardışık hata eşiği aşılırsa kutu pasifleşir (yönetici panelde görür).
 */
class MailboxPoller
{
    public function __construct(
        private readonly MailboxReader $reader,
        private readonly InboundEmailProcessor $processor,
        private readonly SupportAdminAlerts $alerts,
    ) {}

    /** Etkin tüm IMAP kutularını sırayla yoklar; işlenen ileti sayısını döndürür. */
    public function pollAll(): int
    {
        $processed = 0;

        SupportMailbox::query()->where('is_active', true)->where('driver', MailboxDriver::Imap->value)->orderBy('id')
            ->each(function (SupportMailbox $mailbox) use (&$processed): void {
                $processed += $this->poll($mailbox);
            });

        return $processed;
    }

    /** Tek kutuyu yoklar; başka bir işlem kutuyu yokluyorsa atlar. İşlenen ileti sayısını döndürür. */
    public function poll(SupportMailbox $mailbox): int
    {
        $lock = Cache::lock('support:poll-mailbox:'.$mailbox->getKey(), (int) config('support.inbound.poll.lock_seconds'));

        if (! $lock->get()) {
            return 0;
        }

        try {
            return $this->read($mailbox);
        } finally {
            $lock->release();
        }
    }

    private function read(SupportMailbox $mailbox): int
    {
        try {
            $messages = $this->reader->fetchNew($mailbox, (int) $mailbox->last_uid, (int) config('support.inbound.poll.batch_size'));
        } catch (MailboxReadFailed $exception) {
            $this->markFailure($mailbox, $exception);

            return 0;
        }

        foreach ($messages as $message) {
            $message->oversizedBytes === null
                ? $this->processor->process($mailbox, $message->raw, $message->uid)
                : $this->processor->rejectOversized($mailbox, $message->uid, $message->oversizedBytes);

            // İlerleme her iletiden sonra kalıcıdır; tek bozuk ileti kutuyu tıkamaz ve yeniden okunmaz.
            $mailbox->forceFill(['last_uid' => (string) $message->uid])->save();
        }

        $mailbox->forceFill([
            'consecutive_failures' => 0,
            'last_error' => null,
            'last_polled_at' => now(),
            'last_received_at' => $messages === [] ? $mailbox->last_received_at : now(),
        ])->save();

        return count($messages);
    }

    private function markFailure(SupportMailbox $mailbox, MailboxReadFailed $exception): void
    {
        $failures = $mailbox->consecutive_failures + 1;
        $disable = $failures >= (int) config('support.inbound.poll.max_failures');

        $mailbox->forceFill([
            'consecutive_failures' => $failures,
            'last_error' => Str::limit($exception->getMessage(), 250, ''),
            'last_polled_at' => now(),
            'is_active' => ! $disable,
        ])->save();

        if ($disable) {
            Log::warning('Support mailbox disabled after repeated failures.', ['mailbox' => $mailbox->public_id, 'failures' => $failures]);
            $this->alerts->mailboxDisabled($mailbox);
        }
    }
}
