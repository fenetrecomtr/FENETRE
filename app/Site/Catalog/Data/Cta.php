<?php

namespace App\Site\Catalog\Data;

/** Plan ya da modül için çağrı düğmesi: satın alma, iletişim ya da ayrıntı bağlantısı. */
final readonly class Cta
{
    public function __construct(
        public string $label,
        public string $href,
        public bool $primary = false,
    ) {}
}
