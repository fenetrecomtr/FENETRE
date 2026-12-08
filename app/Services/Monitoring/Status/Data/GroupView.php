<?php

namespace App\Services\Monitoring\Status\Data;

use App\Services\Monitoring\Status\PublicStatus;

/** Aynı başlık altındaki bileşenler. */
final readonly class GroupView
{
    /** @param  list<ComponentView>  $components */
    public function __construct(
        public string $key,
        public string $name,
        public PublicStatus $status,
        public array $components,
    ) {}
}
