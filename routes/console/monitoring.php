<?php

use App\Jobs\Monitoring\RefreshTlsExpiry;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: izleme motoru.
| Görevler arka planda ve birbirinden bağımsız çalışır (sıra garantisi yoktur); her görev kendi içinde çakışmaz.
*/

// Motor nabzı: zamanlayıcının yaşadığının kanıtı; kesilirse bayatlık hesaplanmaz.
Schedule::command('monitoring:heartbeat')->everyMinute()->withoutOverlapping()->runInBackground();

// Aktif denetim: vadesi gelen izleyiciler kuyruğa yazılır, denetimi kuyruk işçileri yapar.
Schedule::command('monitoring:dispatch-probes')->everyMinute()->withoutOverlapping()->runInBackground();

// Zaman geçişleri: bayatlama, bakım penceresi giriş/çıkışı, olay hatırlatmaları.
Schedule::command('monitoring:evaluate')->everyMinute()->withoutOverlapping()->runInBackground();

// Pasif sinyal: lisans bağının son görülme zamanı dakikada bir izleyiciye yansıtılır (sinyal başına en çok dakikada bir işlenir).
Schedule::command('monitoring:reconcile')->everyMinute()->withoutOverlapping()->runInBackground();

// İzleyicisi olmayan kurulumlara izleyici eklenir (kurulum oluşturulduğunda anında açılmıyorsa güvence).
Schedule::command('monitoring:sync-installations')->everyFiveMinutes()->withoutOverlapping()->runInBackground();

// Özetler: her saat başından 5 dakika sonra bir önceki saat, her gün 00:20'de bir önceki gün.
Schedule::command('monitoring:rollup')->hourlyAt(5)->withoutOverlapping();
Schedule::command('monitoring:rollup --day')->dailyAt('00:20')->withoutOverlapping();

// Sertifika bitiş tarihleri günde bir kez zorla tazelenir.
Schedule::job(new RefreshTlsExpiry)->dailyAt('04:10')->withoutOverlapping();

// Saklama süresi dolan veri her gece, özetleri yazıldıktan sonra temizlenir.
Schedule::command('monitoring:prune')->dailyAt('03:40')->withoutOverlapping();
