<?php

namespace App\Services\Support\Inbound;

/** Tek ekin denetim sonucu: kabul ya da neden kodlu ret (`support_inbound.attachment_reasons.*`). */
final readonly class AttachmentVerdict
{
    private function __construct(
        public ?string $rejection,
    ) {}

    public static function accepted(): self
    {
        return new self(null);
    }

    public static function rejected(string $reason): self
    {
        return new self($reason);
    }

    public function isAccepted(): bool
    {
        return $this->rejection === null;
    }
}
