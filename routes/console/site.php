<?php

use App\Models\Cms\SiteSearchQuery;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: site.
| Yayın zamanlaması, blok pencereleri, temizlik, yönlendirme sayaçları, bağlantı denetimi ve sayfa önbelleği ısıtma.
*/

// Zamanlanmış yayın: zamanı gelen içerik en geç bir dakika içinde yayımlanır; çakışan çalıştırma beklemez.
Schedule::command('site:publish-scheduled')->everyMinute()->withoutOverlapping()->runInBackground();

// Görünürlük penceresi açılan ya da kapanan bloklar önbellek ve arama dizinine bir dakika içinde yansır.
Schedule::command('site:sync-block-windows')->everyMinute()->withoutOverlapping();

// Saklama süresi dolan form kayıtları (KVKK) ve eski 404 sayaç satırları günde bir kez temizlenir.
Schedule::command('site:prune')->dailyAt('03:20')->withoutOverlapping();

// Arama sorgu günlüğünde saklama süresi dolan satırlar toplu budanır.
Schedule::command('model:prune', ['--model' => [SiteSearchQuery::class]])->dailyAt('03:25')->withoutOverlapping();

// Haftalık bağlantı denetimi: kırık site içi bağlantılar günlüğe yazılır (komut çıktısı ve çıkış kodu da kullanılabilir).
Schedule::command('site:audit-links')->weeklyOn(1, '04:10')->withoutOverlapping();

// Sayfa önbelleği dağıtımda ısıtılır; içerik/menü/ayar değişince sayaç artar ve girdiler kendiliğinden eskir, bu satır
// yalnız gece boyunca soğuyan (süresi dolan) sayfaları yeniden doldurur.
Schedule::command('site:warm')->dailyAt('04:40')->withoutOverlapping();

// Arama dizini günlük baştan kurulur: olay dinleyicileri sessizce kaçırdığı değişiklikleri (Meilisearch kesintisi vb.) onarır.
Schedule::command('site:search-reindex')->dailyAt('03:50')->withoutOverlapping();
