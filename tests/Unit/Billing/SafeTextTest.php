<?php

use App\Services\Billing\Gateways\SafeText;

it('masks possible card numbers including space and dash grouped forms', function (string $text) {
    expect(SafeText::clean($text))->toBe('Declined [masked] by issuer');
})->with([
    'plain' => ['Declined 4242424242424242 by issuer'],
    'spaced' => ['Declined 4242 4242 4242 4242 by issuer'],
    'dashed' => ['Declined 4242-4242-4242-4242 by issuer'],
]);

it('keeps short numbers and returns null for blank text', function () {
    expect(SafeText::clean('Order 123456 declined'))->toBe('Order 123456 declined')
        ->and(SafeText::clean('   '))->toBeNull();
});
