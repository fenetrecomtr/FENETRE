<?php

namespace App\Services\Comms\Mail;

/**
 * Geri dönüş kutusunu okuyup bounce/şikayet iletilerini mesaj durumuna işler (`comms:poll-inbound`).
 * DSN olmayan ya da tanınmayan iletiler de okundu işaretlenir; böylece kutu her turda aynı iletilerle şişmez.
 */
class InboundMailPoller
{
    private readonly InboundMailbox $mailbox;

    /** Kutu verilmezse gerçek IMAP kutusu kullanılır (testler sahte kutu enjekte eder). */
    public function __construct(
        private readonly DsnBounceParser $parser,
        private readonly MailEventProcessor $processor,
        ?InboundMailbox $mailbox = null,
    ) {
        $this->mailbox = $mailbox ?? new ImapInboundMailbox;
    }

    /** @return array{read: int, processed: int, ignored: int, duplicate: int}|null Kutu yapılandırılmamışsa null */
    public function poll(int $limit = 50): ?array
    {
        if (! $this->mailbox->isConfigured()) {
            return null;
        }

        $totals = ['read' => 0, 'processed' => 0, 'ignored' => 0, 'duplicate' => 0];

        foreach ($this->mailbox->unread($limit) as $mail) {
            $totals['read']++;
            $event = $this->parser->parse($mail->raw);

            if ($event === null) {
                $totals['ignored']++;
            } else {
                foreach ($this->processor->process('imap', [$event]) as $result => $count) {
                    $totals[$result] += $count;
                }
            }

            $this->mailbox->acknowledge($mail);
        }

        return $totals;
    }
}
