<?php

use App\Models\Support\SupportTag;

it('normalizes the Turkish capital dotted I without a combining dot', function () {
    expect(SupportTag::normalize('  İade  '))->toBe('iade')
        ->and((new SupportTag(['name' => 'İADE']))->name)->toBe('iade');
});
