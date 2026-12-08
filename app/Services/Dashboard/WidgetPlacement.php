<?php

namespace App\Services\Dashboard;

/** Bir kullanıcı için çözülmüş bileşen yerleşimi: sıra listede, genişlik ve gizlilik burada. */
final readonly class WidgetPlacement
{
    /** @param  class-string  $class */
    public function __construct(
        public string $key,
        public string $class,
        public int $span,
        public bool $hidden,
        public bool $hideable,
    ) {}
}
