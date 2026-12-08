<?php

namespace App\Services\Support\Portal\Data;

/** Müşteriye gösterilen bir ileti: yazar, zaman, metin ve ekleri (iç not ve sistem olayları buraya hiç girmez). */
final readonly class PortalMessageView
{
    /**
     * @param  string  $author  Gösterilen ad (müşterinin kendi iletisinde "Siz", ekipte ajan adı ya da "Destek Ekibi").
     * @param  bool  $fromTeam  İleti destek ekibinden mi?
     * @param  string|null  $body  Düz metin gövde; anonimleştirilmişse null.
     * @param  list<array{name: string, size: string, url: string}>  $attachments
     */
    public function __construct(
        public int $id,
        public string $author,
        public bool $fromTeam,
        public string $iso,
        public string $time,
        public ?string $body,
        public bool $redacted,
        public array $attachments,
    ) {}
}
