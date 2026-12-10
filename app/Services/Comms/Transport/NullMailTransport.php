<?php

namespace App\Services\Comms\Transport;

use App\Contracts\Comms\MailTransport;

/** Hiçbir şey göndermeyen sürücü: kabul eder ve atar (yük testi, kapalı ortamlar). Üretimde reddedilir (`DevOnlyDriverGuard`). */
class NullMailTransport implements MailTransport
{
    public function name(): string
    {
        return 'null';
    }

    public function send(MailEnvelope $envelope): TransportResult
    {
        if (DevOnlyDriverGuard::blocked()) {
            return TransportResult::permanentFailure($this->name(), DevOnlyDriverGuard::reason($this->name()));
        }

        return TransportResult::accepted($this->name());
    }
}
