<?php

/*
| Eşzamanlılık testi için işçi: argümanlar `kapsam yıl adet`. Her numarayı AYRI bir işlemde alır (gerçek belge
| yazımında olduğu gibi kilidi işlem sonuna kadar tutar) ve aldığı sayıları satır satır yazdırır.
*/

use App\Enums\Billing\BillingSequenceScope;
use App\Services\Billing\Numbering\BillingNumberGenerator;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Tests\Support\TestSafety;

require __DIR__.'/../../../vendor/autoload.php';

$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

try {
    TestSafety::assertTestDatabase((string) DB::connection()->getDatabaseName());
} catch (RuntimeException $exception) {
    // Korumayı açıkça başarısız kapatır: geliştirme veritabanına yazılmaz.
    fwrite(STDERR, $exception->getMessage().PHP_EOL);
    exit(3);
}

[, $scope, $year, $count] = $argv;
$generator = $app->make(BillingNumberGenerator::class);

for ($i = 0; $i < (int) $count; $i++) {
    echo DB::transaction(fn (): int => $generator->nextSequence(BillingSequenceScope::from($scope), (int) $year)), "\n";
}
