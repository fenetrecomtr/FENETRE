<?php

namespace App\Site\Publishing\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/** Zamanlanmış yayın yapılamadı; yönetici bildirimi bu olaya bağlanır. */
final class ScheduledPublishFailed
{
    use Dispatchable;

    public function __construct(public readonly Model $translation, public readonly string $reason) {}
}
