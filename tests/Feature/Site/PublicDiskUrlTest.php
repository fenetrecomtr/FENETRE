<?php

use Illuminate\Support\Facades\Storage;

/**
 * Genel disk adresi host'tan bağımsızdır: medya, sayfayı sunan kökene göre çözülür (CSP `img-src 'self'`).
 */
it('genel disk adreslerini göreli üretir', function (): void {
    expect(Storage::disk('public')->url('media/logo.webp'))
        ->toBe('/storage/media/logo.webp');
});
