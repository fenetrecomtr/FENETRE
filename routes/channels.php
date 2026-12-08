<?php

/*
|--------------------------------------------------------------------------
| Yayın (Reverb) kanal yetkilendirmeleri
|--------------------------------------------------------------------------
| Her kanal panel izinleriyle (`Gate::allows`) yetkilendirilir. Kanal tanımları alan başına ayrı dosyadadır
| (`routes/channels/*.php`: dashboard.php, monitoring.php, support.php ...); her alan kendi dosyasını ekler.
*/

foreach (glob(__DIR__.'/channels/*.php') ?: [] as $channelFile) {
    require $channelFile;
}
