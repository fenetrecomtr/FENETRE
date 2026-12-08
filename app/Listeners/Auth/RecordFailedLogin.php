<?php

namespace App\Listeners\Auth;

use App\Models\User;
use App\Support\Security\LoginGuard;
use Illuminate\Auth\Events\Failed;

/** Hatalı giriş: deneme kaydı, sayaç ve kademeli kilit (`LoginGuard`). */
final class RecordFailedLogin
{
    public function __construct(private readonly LoginGuard $guard) {}

    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        if (is_string($email) && $email !== '') {
            $this->guard->recordFailure($event->user instanceof User ? $event->user : null, $email);
        }
    }
}
