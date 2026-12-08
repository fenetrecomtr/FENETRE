<?php

use App\Models\Ops\HealthCheckResult;
use App\Support\Ops\DevProcesses;
use Illuminate\Support\Facades\Schedule;

/*
| Zamanlanmış görevler: operasyon (sağlık denetimi ve yedekleme).
| Saatler birbirini ezmeyecek şekilde dağıtılmıştır; her görev kendi içinde çakışmaz.
*/

// Sağlık denetimleri her dakika çalışır; bu çalıştırma aynı zamanda zamanlayıcının canlılık kanıtıdır.
Schedule::command('ops:health --scheduled --fail-on=never')->everyMinute()->withoutOverlapping()->runInBackground();

// Süresi dolan sağlık denetimi sonuçları (varsayılan 14 gün) temizlenir.
Schedule::command('model:prune', ['--model' => [HealthCheckResult::class]])->dailyAt('03:40');

// Gece yedeği (veritabanı + dosyalar), ardından saklama politikasına göre eski yedeklerin temizliği.
Schedule::command('ops:backup --type=full --trigger=schedule')->dailyAt('02:10')->withoutOverlapping()->runInBackground();
Schedule::command('ops:backup:prune')->dailyAt('03:00')->withoutOverlapping();

// Haftalık geri yükleme doğrulaması: yedek, boş bir doğrulama veritabanına yüklenip sayımlarla sınanır.
Schedule::command('ops:backup:verify')->weeklyOn(0, '04:30')->withoutOverlapping()->runInBackground();

// Geliştirmede `composer dev`: kuyruk işçileri, zamanlayıcı ve gerçek zamanlı kanal Vite ve web sunucusuyla birlikte başlar.
DevProcesses::register();
