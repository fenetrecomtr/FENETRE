<?php

use Illuminate\Support\Facades\Schedule;

// security.txt geçerlilik süresi dolmadan yöneticiler uyarılır; süresi dolan dosya yayından kalkar.
Schedule::command('security-txt:check')->daily()->withoutOverlapping();

// Saklama süresi dolan günlük kayıtları ve giriş denemeleri her gece temizlenir.
Schedule::command('security:prune')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('activity:prune')->dailyAt('03:30')->withoutOverlapping();

// Konu bazlı zamanlanmış görev dosyaları (`routes/console/*.php`): her alan kendi görevlerini ayrı dosyada tanımlar.
foreach (glob(base_path('routes/console/*.php')) ?: [] as $scheduleFile) {
    require $scheduleFile;
}
