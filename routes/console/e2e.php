<?php

use App\Models\Monitoring\Component;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Console\Command\Command;
use Tests\Feature\Monitoring\Status\StatusFixtures;
use Tests\Support\E2e\Harness;

/*
| Tarayıcı uçtan uca testi (Playwright) komutları.
| Yalnız `E2E_HARNESS=1` iken ve test sınıfları yüklüyken (geliştirme bağımlılıkları) kaydedilir; üretimde
| bu dosya hiçbir komut tanımlamaz.
*/

if (getenv('E2E_HARNESS') !== '1' || ! class_exists(Harness::class)) {
    return;
}

Artisan::command('e2e:prepare', function (): int {
    Harness::prepare((string) getenv('E2E_PASSWORD'), [
        'owner' => (string) getenv('E2E_TOTP_SECRET_OWNER'),
        'admin' => (string) getenv('E2E_TOTP_SECRET_ADMIN'),
    ]);
    $this->info('Uçtan uca başlangıç verisi hazır.');

    return Command::SUCCESS;
})->purpose('Uçtan uca testler için beş rol hesabını ve başlangıç verisini oluşturur (yalnız test veritabanı)');

Artisan::command('e2e:sell-plan', function (): int {
    $this->line(Harness::sellPlan());

    return Command::SUCCESS;
})->purpose('Tohumlanan bir planı satışa açıp kodunu yazar (yalnız test veritabanı)');

Artisan::command('e2e:profile-account', function (): int {
    $this->line(Harness::profileAccount());

    return Command::SUCCESS;
})->purpose('Yeni bir müşterinin doğrulanmış hesabının e-postasını yazar (yalnız test veritabanı)');

Artisan::command('e2e:ticket-link', function (): int {
    $this->line(Harness::ticketLink());

    return Command::SUCCESS;
})->purpose('Yeni bir destek talebinin jetonlu takip adresini yazar (yalnız test veritabanı)');

Artisan::command('e2e:invoices-account', function (): int {
    $this->line(Harness::invoicesAccount());

    return Command::SUCCESS;
})->purpose('Ödenmiş bir satın alması olan müşteri hesabının e-postasını yazar (yalnız test veritabanı)');

Artisan::command('e2e:account-link {kind : verify ya da password} {email}', function (string $kind, string $email): int {
    $this->line(Harness::accountLink($kind, $email));

    return Command::SUCCESS;
})->purpose('Hesaba gönderilecek doğrulama ya da parola bağlantısını yazar (yalnız test veritabanı)');

Artisan::command('e2e:account-reset-tokens', function (): int {
    Harness::forgetResetTokens();

    return Command::SUCCESS;
})->purpose('Müşteri parola jetonlarını siler (yalnız test veritabanı)');

Artisan::command('e2e:speculation {value : off ya da moderate}', function (string $value): int {
    $this->line(Harness::speculation($value));

    return Command::SUCCESS;
})->purpose('Sayfa ön getirme ayarını değiştirip önceki değeri yazar (yalnız test veritabanı)');

Artisan::command('e2e:status-page {state : on ya da off}', function (string $state): int {
    Harness::assertSafe();
    StatusFixtures::enable($state === 'on');

    if ($state === 'on') {
        // Gün tablosu yalnız kesintisi olan hizmette çizilir: bir hizmet ve bugüne ait kesinti kaydı.
        $component = Component::query()->where('key', 'e2e_service')->first() ?? StatusFixtures::component('e2e_service');
        $component->daily()->updateOrCreate(['day' => now()->utc()->toDateString()], ['up_seconds' => 80_000, 'degraded_seconds' => 0, 'down_seconds' => 3_600, 'maintenance_seconds' => 0]);
    }

    Cache::flush();

    return Command::SUCCESS;
})->purpose('Halka açık durum sayfasını örnek kesintiyle açar ya da kapatır (yalnız test veritabanı)');

Artisan::command('e2e:count {--connection= : Bağlantı adı (boşsa varsayılan)}', function (): int {
    $connection = $this->option('connection');
    $this->line((string) json_encode(Harness::counts(is_string($connection) && $connection !== '' ? $connection : null)));

    return Command::SUCCESS;
})->purpose('Tüm tabloların satır sayısını JSON olarak yazar');

Artisan::command('e2e:query {sql} {--binding=* : Sıralı bağlama değerleri}', function (string $sql): int {
    $this->line((string) json_encode(Harness::select($sql, array_values((array) $this->option('binding'))), JSON_UNESCAPED_UNICODE));

    return Command::SUCCESS;
})->purpose('Test veritabanında tek bir SELECT sorgusu çalıştırıp JSON yazar');

Artisan::command('e2e:users-fingerprint {--connection= : Bağlantı adı (boşsa varsayılan)} {--email= : Yalnız bu hesap}', function (): int {
    $connection = $this->option('connection');
    $email = $this->option('email');
    $this->line((string) json_encode(Harness::usersFingerprint(
        is_string($connection) && $connection !== '' ? $connection : null,
        is_string($email) && $email !== '' ? $email : null,
    )));

    return Command::SUCCESS;
})->purpose('Hesap tablosunun parmak izini JSON olarak yazar (yönetim hesabı değişmedi kanıtı)');

Artisan::command('e2e:lang {locale} {key}', function (string $locale, string $key): int {
    $this->line((string) json_encode(__($key, [], $locale), JSON_UNESCAPED_UNICODE));

    return Command::SUCCESS;
})->purpose('Bir çeviri anahtarının verilen dildeki değerini JSON olarak yazar (testler çeviriyi koda gömmez)');

Artisan::command('e2e:observe {monitor : İzleyicinin public_id değeri} {outcome : ok, slow veya fail} {--times=1 : Tekrar sayısı}', function (string $monitor, string $outcome): int {
    Harness::observe($monitor, $outcome, (int) $this->option('times'));
    $this->info('Denetim sonucu işlendi.');

    return Command::SUCCESS;
})->purpose('İzleme motoruna ağsız bir denetim sonucu verir (yalnız test veritabanı)');
