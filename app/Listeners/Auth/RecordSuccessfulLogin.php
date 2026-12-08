<?php

namespace App\Listeners\Auth;

use App\Models\User;
use App\Support\Security\LoginGuard;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;

/**
 * Başarılı kimlik doğrulama: deneme kaydı, sayaç sıfırlama, son giriş bilgisi ve yeni cihaz bildirimi.
 * "Beni hatırla" çerezinin oturumu yeniden kurması gerçek bir giriş değildir ve atlanır; aksi halde saldırganın
 * hatalı denemeleri meşru kullanıcının çerezi her yenilendiğinde silinir ve gereksiz yeni cihaz e-postası üretilir.
 */
final class RecordSuccessfulLogin
{
    public function __construct(private readonly LoginGuard $guard) {}

    public function handle(Login $event): void
    {
        $guard = Auth::guard($event->guard);

        if ($guard instanceof SessionGuard && $guard->viaRemember()) {
            return;
        }

        if ($event->user instanceof User) {
            $this->guard->recordSuccess($event->user);
        }
    }
}
