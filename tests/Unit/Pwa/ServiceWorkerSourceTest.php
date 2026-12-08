<?php

/** resources/pwa/sw.js statik içerik denetimi: veri sızıntısı kuralının mekanik zorlaması. */
beforeEach(function () {
    $this->source = file_get_contents(resource_path('pwa/sw.js'));
});

it('writes to a cache from exactly one guarded place', function () {
    expect(substr_count($this->source, '.put('))->toBe(1);

    // Tek yazım noktası store() içindedir ve isCacheable kapısından sonra gelir.
    preg_match('/async function store\(.*?\n\}/s', $this->source, $store);

    expect($store[0])->toContain('.put(')
        ->and(strpos($store[0], 'isCacheable(response)'))->toBeLessThan(strpos($store[0], '.put('));
});

it('never stores navigation responses', function () {
    preg_match('/async function navigate\(.*?\n\}/s', $this->source, $navigate);

    expect($navigate[0])->not->toContain('.put(')->not->toContain('store(');
});

it('rejects private, uncacheable and non-basic responses', function () {
    preg_match('/function isCacheable\(.*?\n\}/s', $this->source, $gate);

    expect($gate[0])->toContain('response.ok')
        ->toContain("response.type === 'basic'")
        ->toContain('no-store|private')
        ->toContain('set-cookie');
});

it('does not use notification, push or background sync APIs', function () {
    expect($this->source)->not->toMatch('/Notification|PushManager|\bpush\b|\bsync\b|showNotification/i');
});

it('only handles same-origin GET requests', function () {
    expect($this->source)->toContain("request.method === 'GET'")->toContain('url.origin === self.location.origin');
});

it('requires the offline page at install but tolerates failing optional precache entries', function () {
    preg_match('/async function precache\(.*?\n\}/s', $this->source, $precache);

    expect($precache[0])->toContain('await load(PWA_CONFIG.offlineUrl)')
        ->toContain('Promise.allSettled(PWA_CONFIG.precache')
        ->not->toContain('Promise.all(');
});

it('writes responses to the cache in the background', function () {
    preg_match('/async function cacheFirst\(.*?\n\}/s', $this->source, $strategy);

    expect($strategy[0])->toContain('event.waitUntil(store(')->not->toContain('await store(');
});
