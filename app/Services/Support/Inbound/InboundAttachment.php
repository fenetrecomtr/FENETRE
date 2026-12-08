<?php

namespace App\Services\Support\Inbound;

/** Gelen iletinin ayrıştırılmış tek eki (içerik bellekte; yalnız denetimden geçerse özel diske yazılır). */
final readonly class InboundAttachment
{
    public function __construct(
        public string $filename,
        public string $content,
        public ?string $declaredMime = null,
    ) {}

    public function size(): int
    {
        return strlen($this->content);
    }
}
