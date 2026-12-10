<?php

use Tests\Contract\ContractTestCase;
use Tests\Contract\Support\ErpClientSource;

uses(ContractTestCase::class);

/*
| Sözleşme kapsamı C-26: madde -> fikstür -> test üçlüsü MEKANİK olarak zorlanır.
|  - `clauses.json`: sözleşme maddeleri (C-01...C-29); her madde en az bir testle eşlenir ve o test dosyada gerçekten bulunur;
|  - `fixture-index.json`: anlık görüntüdeki her cevap şekli bir maddeye (`clause`) ve ERP kaynağındaki türeyiş yerine (`derived_from`) bağlıdır;
|  - `VERSION`: sözleşme sürümü; anlık görüntü ve madde dosyasıyla aynı olmalıdır.
*/

const CONTRACT_DIR = __DIR__.'/../../Fixtures/license-contract';

function contractClauses(): array
{
    return json_decode(file_get_contents(CONTRACT_DIR.'/clauses.json'), true, flags: JSON_THROW_ON_ERROR);
}

it('covers every clause with at least one existing test', function () {
    $clauses = contractClauses()['clauses'];
    $ids = array_column($clauses, 'id');

    expect($ids)->toBe(array_map(fn (int $n): string => sprintf('C-%02d', $n), range(1, 29)));

    foreach ($clauses as $clause) {
        expect($clause['tests'])->not->toBeEmpty("{$clause['id']} hiçbir testle eşlenmemiş");

        foreach ($clause['tests'] as $test) {
            // Eşleme, bir `it('<ad>...` çağrısının başlangıcına bağlanır (ad uzun bir test adının başı olabilir); yorum/alt dizge eşleşmesi sayılmaz.
            $file = __DIR__.'/../../'.$test['file'];

            expect(is_file($file))->toBeTrue("{$clause['id']}: {$test['file']} yok")
                ->and(preg_match('/\b(?:it|test)\(\s*\''.preg_quote(addcslashes($test['name'], "'"), '/').'/', (string) file_get_contents($file)))->toBe(1, "{$clause['id']}: '{$test['name']}' {$test['file']} içinde bulunamadı");
        }
    }
});

it('keeps the contract version identical in VERSION, the clauses and the snapshot', function () {
    $version = (int) trim((string) file_get_contents(CONTRACT_DIR.'/VERSION'));
    $snapshot = json_decode(file_get_contents(__DIR__.'/../../Fixtures/license-contract.v1.json'), true, flags: JSON_THROW_ON_ERROR);

    expect($version)->toBe(contractClauses()['contract_version'])->and($version)->toBe($snapshot['contract_version']);
});

it('ties every snapshot payload shape to a clause and to its derivation in the client source', function () {
    $snapshot = json_decode(file_get_contents(__DIR__.'/../../Fixtures/license-contract.v1.json'), true, flags: JSON_THROW_ON_ERROR);
    $index = json_decode(file_get_contents(CONTRACT_DIR.'/fixture-index.json'), true, flags: JSON_THROW_ON_ERROR);
    $clauseIds = array_column(contractClauses()['clauses'], 'id');

    expect(array_keys($index['payloads']))->toEqualCanonicalizing(array_keys($snapshot['payloads']));

    foreach ($index['payloads'] as $name => $entry) {
        expect($clauseIds)->toContain($entry['clause'])
            ->and(trim((string) ($entry['derived_from'] ?? '')))->not->toBe('', "{$name}: derived_from boş");
    }
});

it('derives the documented client files only from an existing client source when available', function () {
    if (! ErpClientSource::available()) {
        $this->markTestSkipped('ERP istemci kaynağı bulunamadı.');
    }

    $index = json_decode(file_get_contents(CONTRACT_DIR.'/fixture-index.json'), true, flags: JSON_THROW_ON_ERROR);

    foreach ($index['payloads'] as $entry) {
        preg_match_all('#modules/[A-Za-z0-9_/.]+\.php#', $entry['derived_from'], $files);

        foreach ($files[0] as $relative) {
            expect(is_file(ErpClientSource::path($relative)))->toBeTrue("{$relative} ERP kaynağında yok");
        }
    }
});

it('keeps every fixture file valid json', function () {
    foreach (glob(__DIR__.'/../../Fixtures/license-contract*.json') ?: [] as $file) {
        expect(json_decode((string) file_get_contents($file), true))->toBeArray($file);
    }

    foreach (glob(CONTRACT_DIR.'/*.json') ?: [] as $file) {
        expect(json_decode((string) file_get_contents($file), true))->toBeArray($file);
    }
});
