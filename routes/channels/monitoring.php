<?php

use App\Auth\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| İzleme canlı akış kanalları
|--------------------------------------------------------------------------
| `monitoring`: kurulum durum geçişleri, olaylar ve durum sayfası bileşenleri (özet akışı).
| `monitoring.monitor.{publicId}`: tek izleyicinin geçişleri (ayrıntı sayfası).
| İkisi de yalnız `monitoring.view` iznine sahip etkin yöneticiye açıktır; genel (public) kanal yoktur. Yayınlanan
| yükler yalnız kayıt kimliği ve durum taşır, veriyi istemci sunucudan yetkili olarak okur.
*/

Broadcast::channel('monitoring', fn (User $user): bool => $user->hasPermission(Permission::MonitoringView));

Broadcast::channel('monitoring.monitor.{publicId}', fn (User $user, string $publicId): bool => $user->hasPermission(Permission::MonitoringView));
