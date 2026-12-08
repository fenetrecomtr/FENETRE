<?php

use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: site.
| Görevler bu dosyaya ilgili uygulama görevi tarafından eklenir (`Schedule::command(...)`).
*/

// Zamanlanmış yayın: zamanı gelen içerik en geç bir dakika içinde yayımlanır; çakışan çalıştırma beklemez.
Schedule::command('site:publish-scheduled')->everyMinute()->withoutOverlapping()->runInBackground();

// Görünürlük penceresi açılan ya da kapanan bloklar önbellek ve arama dizinine bir dakika içinde yansır.
Schedule::command('site:sync-block-windows')->everyMinute()->withoutOverlapping();

// Saklama süresi dolan form kayıtları (KVKK) ve eski 404 sayaç satırları günde bir kez temizlenir.
Schedule::command('site:prune')->dailyAt('03:20')->withoutOverlapping();

// Yönlendirme isabet sayaçları önbellekte birikir; toplu olarak veritabanına yazılır.
Schedule::command('site:flush-redirect-hits')->everyFiveMinutes()->withoutOverlapping();

// Haftalık bağlantı denetimi: kırık site içi bağlantılar günlüğe yazılır (komut çıktısı ve çıkış kodu da kullanılabilir).
Schedule::command('site:audit-links')->weeklyOn(1, '04:10')->withoutOverlapping();

// Sayfa önbelleği dağıtımda ısıtılır; içerik/menü/ayar değişince sayaç artar ve girdiler kendiliğinden eskir, bu satır
// yalnız gece boyunca soğuyan (süresi dolan) sayfaları yeniden doldurur.
Schedule::command('site:warm')->dailyAt('04:40')->withoutOverlapping();
