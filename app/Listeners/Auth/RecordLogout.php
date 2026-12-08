<?php

namespace App\Listeners\Auth;

use App\Models\User;
use App\Support\Security\SecurityLog;
use App\Support\Security\SudoMode;
use Illuminate\Auth\Events\Logout;

/** Çıkış: sudo penceresi kapanır ve olay kimlik doğrulama günlüğüne yazılır. */
final class RecordLogout
{
    public function handle(Logout $event): void
    {
        SudoMode::forget();

        if ($event->user instanceof User) {
            SecurityLog::auth('logout', $event->user);
        }
    }
}
