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
*/

foreach (DashboardDomain::cases() as $domain) {
    Broadcast::channel($domain->channel(), fn (User $user): bool => PanelChannelAuthorizer::canJoin($user, $domain));
}

Broadcast::channel('App.Models.User.{id}', fn (User $user, int|string $id): bool => PanelChannelAuthorizer::canJoinUserChannel($user, $id));
