<?php

use App\Enums\Licensing\ReleaseStatus;
use App\Models\License;
use App\Models\LicenseRelease;
use App\Services\Licensing\Release\ReleaseSelector;

beforeEach(function () {
    $this->selector = app(ReleaseSelector::class);
});

/** Yayında (ya da verilen durumda) bir sürüm kaydı; paket dosyası seçim için gerekmez. */
function seedRelease(string $version, string $channel = 'stable', ?string $minFrom = null, ReleaseStatus $status = ReleaseStatus::Published): LicenseRelease
{
    return LicenseRelease::factory()->create([
        'version' => $version,
        'status' => $status,
        'channel' => $channel,
        'min_from_version' => $minFrom,
        'package_path' => $version.'/'.$version.'.zip',
        'package_size' => 1024,
        'sha256' => hash('sha256', $version),
        'published_at' => now(),
    ]);
}

it('offers the highest published version newer than the client', function () {
    seedRelease('1.1.0');
    seedRelease('1.3.0');
    seedRelease('1.2.0');

    expect($this->selector->for(License::factory()->create(), '1.0.0')->version)->toBe('1.3.0');
});

it('offers nothing when the client is current or newer', function () {
    seedRelease('1.1.0');
    $license = License::factory()->create();

    expect($this->selector->for($license, '1.1.0'))->toBeNull()
        ->and($this->selector->for($license, '2.0.0'))->toBeNull();
});

it('never offers drafts, failed, processing or withdrawn releases', function (ReleaseStatus $status) {
    seedRelease('1.1.0', status: $status);

    expect($this->selector->for(License::factory()->create(), '1.0.0'))->toBeNull();
})->with([ReleaseStatus::Draft, ReleaseStatus::Failed, ReleaseStatus::Processing, ReleaseStatus::Withdrawn]);

it('serves a bridge release when the client cannot jump directly', function () {
    seedRelease('1.1.0', minFrom: '1.0.0');
    seedRelease('1.2.0', minFrom: '1.1.0');
    $license = License::factory()->create();

    expect($this->selector->for($license, '1.0.0')->version)->toBe('1.1.0')
        ->and($this->selector->for($license, '1.1.0')->version)->toBe('1.2.0')
        ->and($this->selector->for($license, '0.9.0'))->toBeNull();
});

it('shows beta releases only to licenses on the beta channel', function () {
    seedRelease('1.1.0');
    seedRelease('1.2.0', 'beta');

    $stable = License::factory()->create();
    $beta = License::factory()->create();
    $beta->forceFill(['update_channel' => 'beta'])->save();

    expect($this->selector->for($stable->fresh(), '1.0.0')->version)->toBe('1.1.0')
        ->and($this->selector->for($beta->fresh(), '1.0.0')->version)->toBe('1.2.0');
});

it('treats an unknown license channel as stable and ignores malformed client versions', function () {
    seedRelease('1.1.0');
    seedRelease('1.2.0', 'beta');
    $license = License::factory()->create();
    $license->forceFill(['update_channel' => 'nightly'])->save();

    expect($this->selector->for($license->fresh(), '1.0.0')->version)->toBe('1.1.0')
        ->and($this->selector->for($license->fresh(), 'latest'))->toBeNull();
});

it('ignores a published release without a package file or digest', function () {
    $release = seedRelease('1.1.0');
    LicenseRelease::query()->whereKey($release->getKey())->toBase()->update(['package_path' => null]);

    expect($this->selector->for(License::factory()->create(), '1.0.0'))->toBeNull();
});
