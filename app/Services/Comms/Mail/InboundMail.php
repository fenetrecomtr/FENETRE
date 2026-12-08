<?php

namespace App\Services\Comms\Mail;

/** Gelen kutusundan okunan ham ileti (başlık + gövde); `id` kutudaki benzersiz kimliktir. */
final readonly class InboundMail
{
    public function __construct(public string $id, public string $raw) {}
}
