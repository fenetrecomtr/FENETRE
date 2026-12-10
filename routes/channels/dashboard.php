<?php

use App\Broadcasting\PanelChannelAuthorizer;
use App\Models\User;
use App\Support\Dashboard\DashboardDomain;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Kontrol Paneli kanalları
|--------------------------------------------------------------------------
| `panel.{alan}`: alanın verisini görme izni olan yöneticiler. Kullanıcı kanalı (`App.Models.User.{id}`): Filament
| bildirim merkezinin varsayılan kanal adı; yalnız hesabın sahibi. Genel (public) ve `presence` kanal kullanılmaz.
| Önek taşımayan kanal adlarında Laravel oturumsuz isteği de geri çağrıya iletir; bu yüzden kullanıcı `null` olabilir ve reddedilir.
*/

foreach (DashboardDomain::cases() as $domain) {
    Broadcast::channel($domain->channel(), fn (?User $user): bool => $user instanceof User && PanelChannelAuthorizer::canJoin($user, $domain));
}

Broadcast::channel('App.Models.User.{id}', fn (?User $user, int|string $id): bool => $user instanceof User && PanelChannelAuthorizer::canJoinUserChannel($user, $id));
