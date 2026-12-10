<?php

/*
|--------------------------------------------------------------------------
| Lisans sunucusu dizisi 01: imza anahtarı üretim yolunun yalıtılmış denemesi
|--------------------------------------------------------------------------
| Üretim boyunda (varsayılan 4096 bit) gerçek bir anahtar çifti üretir, özel dosyanın 0400 iznini, çıktının yalnız genel
| kısım içermesini ve sağlık denetimini sınar. Her şey TEK veritabanı işleminde yapılır ve GERİ ALINIR; anahtar dosyası
| geçici dizindedir ve silinir. Kullanım: php keys-probe.php [bit]. Çıktı: tek satır JSON.
*/

use App\Models\LicenseSigningKey;
use App\Services\Licensing\SigningKeyManager;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 3).'/vendor/autoload.php';

$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// Üretim ortamında çalışmaz: deneme anahtar satırlarını (işlem içinde, geri alınmak üzere) siler.
if ($app->environment('production')) {
    fwrite(STDERR, "Üretim ortamında çalışmaz\n");
    exit(3);
}

$bits = (int) ($argv[1] ?? 4096);
$directory = sys_get_temp_dir().'/license-suite-keys-'.bin2hex(random_bytes(4));
config(['licensing.signing.keys_directory' => $directory, 'licensing.signing.passphrase_file' => null]);

$result = ['ok' => false];

DB::beginTransaction();

try {
    LicenseSigningKey::query()->delete();
    $manager = app(SigningKeyManager::class);
    $key = $manager->generate('suite-key', $bits);
    $path = $directory.'/suite-key.pem';

    $result = [
        'ok' => true,
        'bits' => $bits,
        'permissions' => decoct(fileperms($path) & 0777),
        'public_only' => str_contains($key->public_key_pem, 'BEGIN PUBLIC KEY') && ! str_contains($key->public_key_pem, 'PRIVATE'),
        'health' => $manager->health(),
    ];
} catch (Throwable $exception) {
    $result['error'] = $exception::class;
} finally {
    DB::rollBack();

    foreach (glob($directory.'/*') ?: [] as $file) {
        @chmod($file, 0600);
        @unlink($file);
    }

    @rmdir($directory);
}

echo json_encode($result, JSON_UNESCAPED_SLASHES)."\n";
