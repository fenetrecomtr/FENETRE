<?php

use Illuminate\Support\Facades\Process;
use Tests\TestCase;

uses(TestCase::class);

/*
| Yayın provası betiği: sözdizimi ve koruma kuralları her çalışmada denetlenir. Tam prova (kurulum, paket,
| dağıtım, duman testi) dakikalar sürer ve gerçek MySQL ister; yalnız RELEASE_REHEARSAL=1 ile ve
| REHEARSAL_DB=<ad>_testing_<ek> verilince çalışır.
*/

function rehearsalScript(): string
{
    return base_path('deploy/scripts/release-rehearsal.sh');
}

it('is an executable, syntactically valid shell script', function () {
    expect(is_executable(rehearsalScript()))->toBeTrue()
        ->and(Process::run(['bash', '-n', rehearsalScript()])->successful())->toBeTrue();
});

it('refuses to run without a rehearsal database', function () {
    $result = Process::env(['REHEARSAL_DB' => ''])->run(['bash', rehearsalScript()]);

    expect($result->exitCode())->toBe(2)->and($result->output())->toContain('REHEARSAL_DB zorunlu');
});

it('refuses database names that are not test databases', function (string $name) {
    $result = Process::env(['REHEARSAL_DB' => $name])->run(['bash', rehearsalScript()]);

    expect($result->exitCode())->toBe(2)->and($result->output())->toContain('_testing');
})->with(['production-like' => 'site_production', 'plain' => 'site', 'suffix inside' => 'site_testing_x_y']);

it('refuses a table prefix with unsafe characters', function () {
    $result = Process::env(['REHEARSAL_DB' => 'rehearsal_guard_testing_x', 'REHEARSAL_DB_PREFIX' => 'bad prefix;'])->run(['bash', rehearsalScript()]);

    expect($result->exitCode())->toBe(2)->and($result->output())->toContain('REHEARSAL_DB_PREFIX');
});

it('never writes secrets into the script file', function () {
    expect(file_get_contents(rehearsalScript()))->not->toMatch('/(PASSWORD|SECRET|TOKEN)=(?!placeholder)[^$"\'\s{%]{6,}/');
});

it('runs the full rehearsal green on a clean copy', function () {
    $result = Process::env(['REHEARSAL_DB' => (string) getenv('REHEARSAL_DB')])->timeout(1800)->run(['bash', rehearsalScript()]);

    expect($result->exitCode())->toBe(0, $result->output());
})->skip(fn (): bool => getenv('RELEASE_REHEARSAL') !== '1' || ! getenv('REHEARSAL_DB'), 'RELEASE_REHEARSAL=1 ve REHEARSAL_DB gerekir.');

it('runs the full rehearsal green with a table prefix (migrate, seed, pages)', function () {
    $result = Process::env(['REHEARSAL_DB' => (string) getenv('REHEARSAL_DB'), 'REHEARSAL_DB_PREFIX' => 'pfx_'])->timeout(1800)->run(['bash', rehearsalScript()]);

    expect($result->exitCode())->toBe(0, $result->output());
})->skip(fn (): bool => getenv('RELEASE_REHEARSAL') !== '1' || ! getenv('REHEARSAL_DB'), 'RELEASE_REHEARSAL=1 ve REHEARSAL_DB gerekir.');
