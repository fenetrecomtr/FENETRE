<?php

use App\Services\Monitoring\Status\Page\PercentLabel;

/* Çalışma süresi yüzdesi her dilde kendi yazımıyla basılır. */

it('writes the uptime percentage the way each language does', function (string $locale, string $label) {
    expect(PercentLabel::format('99.50', $locale))->toBe($label);
})->with([
    'tr' => ['tr', '%99,50'],
    'en' => ['en', '99.50%'],
    'de' => ['de', "99,50\u{00A0}%"],
    'fr' => ['fr', "99,50\u{00A0}%"],
    'nl' => ['nl', '99,50%'],
]);
