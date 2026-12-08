<?php

use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ClientRules;
use Tests\Contract\Support\PayloadShape;

uses(ContractTestCase::class);

/*
| Geriye uyumluluk anlık görüntüsü: dağıtılmış ERP istemcileri cevap alanlarına güvenir. `tests/Fixtures/license-contract.v1.json`
| her senaryo için alan adı ve tip haritasını sabitler. Mevcut alan silinemez veya tipi değişemez; yeni alan eklemek serbesttir
| (istemci bilinmeyen alanı yok sayar). Sözleşme bilinçli değişirse dosya CONTRACT_SNAPSHOT_WRITE=1 ile yenilenir ve sürüm artırılır.
*/

const SNAPSHOT_FILE = __DIR__.'/../../Fixtures/license-contract.v1.json';

it('keeps every field of the published contract with the same type', function () {
    $shapes = $this->contractShapes();

    if (getenv('CONTRACT_SNAPSHOT_WRITE') === '1') {
        file_put_contents(SNAPSHOT_FILE, json_encode([
            'contract_version' => 1,
            'envelope' => ['payload' => 'string', 'signature' => 'string'],
            'status_values' => ClientRules::STATUSES,
            'errors' => $this->errorSnapshot(),
            'payloads' => $shapes,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    $snapshot = json_decode(file_get_contents(SNAPSHOT_FILE), true, flags: JSON_THROW_ON_ERROR);

    expect($snapshot['contract_version'])->toBe(1)->and(array_keys($snapshot['payloads']))->toBe(array_keys($shapes));

    foreach ($snapshot['payloads'] as $scenario => $fields) {
        foreach ($fields as $field => $type) {
            expect(array_key_exists($field, $shapes[$scenario]))->toBeTrue("{$scenario}: '{$field}' alanı kaldırıldı (geriye uyumsuz)");
            expect($shapes[$scenario][$field])->toBe($type, "{$scenario}: '{$field}' tipi değişti");
        }
    }
});

it('keeps the status values and the envelope shape of the snapshot', function () {
    $snapshot = json_decode(file_get_contents(SNAPSHOT_FILE), true, flags: JSON_THROW_ON_ERROR);
    $envelope = $this->envelope('check');

    expect($snapshot['status_values'])->toBe(ClientRules::STATUSES)
        ->and(PayloadShape::of($envelope))->toBe($snapshot['envelope']);
});

it('keeps the error codes, statuses and retry hints of the snapshot', function () {
    $snapshot = json_decode(file_get_contents(SNAPSHOT_FILE), true, flags: JSON_THROW_ON_ERROR);

    expect($this->errorSnapshot())->toBe($snapshot['errors']);
});
