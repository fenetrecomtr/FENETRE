<?php

use App\Settings\PwaSettings;

const SAMPLE_FINGERPRINT = '14:6D:E9:83:C5:73:06:50:D8:EE:B9:95:2F:34:FC:64:16:A0:83:42:E6:1D:BE:A8:8A:04:96:B2:3F:CF:44:E5';

it('returns an empty JSON list until package and fingerprints are configured', function () {
    $this->get(route('pwa.assetlinks'))->assertOk()->assertExactJson([]);

    app(PwaSettings::class)->fill(['twa_package_name' => 'tld.company.app'])->save();

    $this->get(route('pwa.assetlinks'))->assertOk()->assertExactJson([]);
});

it('publishes the digital asset links document', function () {
    app(PwaSettings::class)->fill(['twa_package_name' => 'tld.company.app', 'twa_sha256_fingerprints' => [SAMPLE_FINGERPRINT]])->save();

    $response = $this->get('/.well-known/assetlinks.json')->assertOk();

    expect($response->headers->get('Content-Type'))->toContain('application/json')
        ->and($response->headers->getCookies())->toBeEmpty()
        ->and($response->json())->toBe([[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => 'tld.company.app',
                'sha256_cert_fingerprints' => [SAMPLE_FINGERPRINT],
            ],
        ]]);
});
