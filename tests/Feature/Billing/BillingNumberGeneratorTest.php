<?php

use App\Enums\Billing\BillingSequenceScope;
use App\Models\Billing\BillingSequence;
use App\Services\Billing\Numbering\BillingNumberGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->numbers = app(BillingNumberGenerator::class);
});

it('produces gap-free formatted numbers per scope', function () {
    $at = CarbonImmutable::parse('2026-05-01');

    expect($this->numbers->next(BillingSequenceScope::Invoice, $at))->toBe('INV-2026-000001')
        ->and($this->numbers->next(BillingSequenceScope::Invoice, $at))->toBe('INV-2026-000002')
        ->and($this->numbers->next(BillingSequenceScope::CreditNote, $at))->toBe('CRN-2026-000001')
        ->and($this->numbers->next(BillingSequenceScope::Order, $at))->toBe('ORD-2026-000001');
});

it('restarts the sequence every year', function () {
    expect($this->numbers->next(BillingSequenceScope::Invoice, CarbonImmutable::parse('2026-12-31')))->toBe('INV-2026-000001')
        ->and($this->numbers->next(BillingSequenceScope::Invoice, CarbonImmutable::parse('2027-01-01')))->toBe('INV-2027-000001')
        ->and($this->numbers->next(BillingSequenceScope::Invoice, CarbonImmutable::parse('2026-12-31')))->toBe('INV-2026-000002');
});

it('reads prefix and padding from configuration', function () {
    config(['billing.numbering.prefixes.invoice' => 'FAT', 'billing.numbering.padding' => 4]);

    expect($this->numbers->next(BillingSequenceScope::Invoice, CarbonImmutable::parse('2026-01-01')))->toBe('FAT-2026-0001');
});

it('gives the number back when the surrounding transaction rolls back', function () {
    $at = CarbonImmutable::parse('2026-03-01');

    try {
        DB::transaction(function () use ($at) {
            $this->numbers->next(BillingSequenceScope::Invoice, $at);

            throw new RuntimeException('belge yazımı başarısız');
        });
    } catch (RuntimeException) {
        // beklenen: numara tüketilmemeli
    }

    expect($this->numbers->next(BillingSequenceScope::Invoice, $at))->toBe('INV-2026-000001')
        ->and(BillingSequence::query()->where('scope', 'invoice')->value('last_number'))->toBe(1);
});

it('allocates unique contiguous numbers across concurrent processes', function () {
    $year = 9999;
    $processes = [];

    // Çocuk süreçler kendi bağlantılarında kalıcı yazar; hazırlık ve temizlik de ayrı bir bağlantıyla yapılır.
    config(['database.connections.billing_probe' => config('database.connections.'.config('database.default'))]);
    $probe = DB::connection('billing_probe');
    $probe->table('billing_sequences')->where('year', $year)->delete();

    try {
        foreach (range(1, 6) as $worker) {
            // Paralel Pest işçisinde veritabanı adı çalışma anında değişir; çocuk süreç aynı veritabanını kullanmalı.
            $process = new Process(
                [PHP_BINARY, base_path('tests/Support/Billing/number-worker.php'), BillingSequenceScope::Order->value, (string) $year, '10'],
                null,
                ['DB_DATABASE' => (string) config('database.connections.'.config('database.default').'.database')],
            );
            $process->start();
            $processes[] = $process;
        }

        $numbers = [];

        foreach ($processes as $process) {
            $process->wait();
            expect($process->getExitCode())->toBe(0, $process->getErrorOutput().$process->getOutput());
            $numbers = array_merge($numbers, array_map('intval', array_filter(explode("\n", trim($process->getOutput())))));
        }
    } finally {
        $probe->table('billing_sequences')->where('year', $year)->delete();
    }

    sort($numbers);

    expect($numbers)->toHaveCount(60)
        ->and(array_unique($numbers))->toHaveCount(60)
        ->and($numbers)->toBe(range(1, 60));
});
