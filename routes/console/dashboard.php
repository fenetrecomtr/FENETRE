<?php

use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: dashboard.
| Komut sınıfları `DashboardDataServiceProvider` tarafından kaydedilir.
*/

// Ölçüm önbelleği, en uzun ölçüm TTL'si (300 sn) ile hizalı olarak 5 dakikada bir ısıtılır.
Schedule::command('dashboard:warm')->everyFiveMinutes()->withoutOverlapping();

// Günlük ölçüm tarihçesi her gün 00:10 UTC'de yazılır (eğilim ve gelir grafiği için).
Schedule::command('dashboard:snapshot')->dailyAt('00:10')->timezone('UTC')->withoutOverlapping();

// Süresi dolan uyarı erteleme kayıtları ve eski son kayıt satırları temizlenir.
Schedule::command('dashboard:prune')->dailyAt('03:45')->withoutOverlapping();
