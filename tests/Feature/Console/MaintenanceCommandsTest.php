<?php

/** Zamanlanmış ve operatör komutlarının çıkış kodu sözleşmesi (başarı / hata). */
it('fails the signing key check when the key directory does not exist', function () {
    config(['licensing.signing.keys_directory' => sys_get_temp_dir().'/anahtar-dizini-yok-'.bin2hex(random_bytes(4))]);

    $this->artisan('licensing:keys:check')->assertFailed();
});

it('refuses to sign a release that does not exist', function () {
    $this->artisan('licensing:releases:sign', ['version' => '0.0.0-yok'])->assertFailed();
});

it('runs the block window sync without changes', function () {
    $this->artisan('site:sync-block-windows')->assertSuccessful();
});

it('reports design system adoption and only fails on raw markup when asked to', function () {
    $this->artisan('design:adoption')->assertSuccessful();
    $this->artisan('design:adoption', ['--fail-on-raw' => true])->assertSuccessful();
});
