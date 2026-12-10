<?php

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

// Veritabanı gerektirmez; yalnızca uygulama konteyneri (base_path, Process) için temel test sınıfını kullanır.
uses(TestCase::class);

/*
| ERP canlı doğrulama koşucusunun güvenlik kuralları (e2e/erp-live): ERP orijinaline asla yazmaz, yalnız izole geçici
| veritabanlarına dokunur, sır dosyalara yazmaz. Bu testler koşucuyu ÇALIŞTIRMAZ; kaynak kurallarını ve yardımcı betikleri doğrular.
*/

function erpLivePath(string $relative = ''): string
{
    return base_path('e2e/erp-live/'.$relative);
}

it('has executable scripts with valid syntax', function (): void {
    foreach (['run.sh', 'lib/common.sh', 'lib/build-package.sh'] as $script) {
        expect(is_executable(erpLivePath($script)))->toBeTrue("{$script} çalıştırılabilir olmalı");
        expect(Process::run(['bash', '-n', erpLivePath($script)])->successful())->toBeTrue("{$script} sözdizimi geçerli olmalı");
    }

    foreach ([erpLivePath('lib/erp-ops.php'), base_path('tests/Support/ErpLive/server-ops.php')] as $script) {
        expect(Process::run([PHP_BINARY, '-l', $script])->successful())->toBeTrue(basename($script).' sözdizimi geçerli olmalı');
    }

    expect(Process::run(['node', '--check', erpLivePath('lib/wizard.mjs')])->successful())->toBeTrue();
});

it('never writes to the original ERP directory', function (): void {
    $runner = (string) file_get_contents(erpLivePath('run.sh'));

    // ERP orijinaline işaret eden değişken yalnızca okuma/kopyalama kaynağı olarak geçer.
    foreach (preg_split('/\R/', $runner) ?: [] as $line) {
        if (! str_contains($line, '$ERP_SRC') || str_starts_with(trim($line), '#')) {
            continue;
        }

        expect($line)->not->toMatch('/\b(rm|mv|sed -i|touch|chmod|tee)\b|\bcp\s.*"\$ERP_SRC[^"]*"\s*$/', "ERP orijinaline yazma ihtimali: {$line}");
        expect($line)->not->toMatch('/>\s*"?\$ERP_SRC/', "ERP orijinaline yönlendirme: {$line}");
    }

    expect($runner)->toContain('rsync -a')->toContain('"$ERP_SRC/" "$ERP/"');
});

it('is confined to isolated temporary databases', function (): void {
    $runner = (string) file_get_contents(erpLivePath('run.sh'));

    expect($runner)
        ->toContain('SERVER_DB="$(grep \'^DB_TEST_DATABASE=\'')
        ->toContain('*_testing_f')
        ->toContain('ERP_DB=erp_copy_live')
        ->toContain('ERP_TEST_DB=erp_copy_testing')
        ->toContain('GRANT ALL PRIVILEGES ON \\`erp\\_copy\\_%\\`.*');

    expect(str_contains($runner, 'DROP DATABASE testerpcrm'))->toBeFalse();
    expect(preg_match('/DB_(PASSWORD|DATABASE)=testerpcrm/', $runner))->toBe(0);
});

it('keeps secrets out of the scripts', function (): void {
    foreach (['run.sh', 'lib/common.sh', 'lib/build-package.sh', 'lib/erp-ops.php', 'lib/wizard.mjs'] as $file) {
        $source = (string) file_get_contents(erpLivePath($file));

        expect($source)->not->toMatch('/(PASSWORD|SECRET|TOKEN)\s*=\s*[\'"][^\'"$][^\'"]{5,}[\'"]/i', "{$file} içinde düz parola/sır olmamalı");
        expect($source)->not->toMatch('/-----BEGIN [A-Z ]*PRIVATE KEY-----/', "{$file} içinde özel anahtar olmamalı");
    }
});

it('refuses to run server operations against a non-test database', function (): void {
    $result = Process::env(['DB_DATABASE' => 'fenetrecomtr', 'APP_ENV' => 'local'])
        ->run([PHP_BINARY, base_path('tests/Support/ErpLive/server-ops.php'), 'dump', 'none']);

    expect($result->successful())->toBeFalse()
        ->and($result->errorOutput().$result->output())->toContain('Güvensiz test veritabanı');
});

it('refuses to run ERP operations when the copy database is not a temporary copy', function (): void {
    $result = Process::env(['DB_DATABASE' => 'testerpcrm1'])
        ->run([PHP_BINARY, erpLivePath('lib/erp-ops.php'), base_path(), 'state']);

    // Kök geçerli olduğundan kök denetimi aşılır; durdurma veritabanı koruması (çıkış kodu 3) yüzünden olmalıdır.
    expect($result->exitCode())->toBe(3)
        ->and($result->errorOutput())->toContain('erp_copy_');
});

it('refuses to run ERP operations when the ERP root path is invalid', function (): void {
    $result = Process::run([PHP_BINARY, erpLivePath('lib/erp-ops.php'), sys_get_temp_dir().'/missing-erp', 'state']);

    expect($result->exitCode())->toBe(2);
});
