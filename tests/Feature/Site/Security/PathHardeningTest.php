<?php

use App\Enums\Cms\PageKind;
use Illuminate\Http\Request;
use Tests\Feature\Site\SiteFixtures;

beforeEach(fn () => SiteFixtures::everywhere(PageKind::Standard, 'about'));

it('answers control characters in the path with a plain 404, never a 500 or redirect', function (string $path) {
    $response = $this->get($path);

    $response->assertNotFound()->assertHeaderMissing('Location');
})->with([
    'CRLF header injection' => ['/a%0D%0ASet-Cookie:x=1'],
    'lone CR' => ['/a%0D'],
    'lone LF' => ['/a%0A'],
    'NUL byte' => ['/a%00b'],
    'backslash' => ['/a%5Cb'],
    'tab' => ['/a%09b'],
]);

it('serves the slashless spelling directly instead of redirecting, and answers duplicate spellings with 404', function () {
    $this->get('/about')->assertOk()->assertHeaderMissing('Location');

    // Büyük harfli ve çift eğik çizgili adresler kanonik değildir: aynı sayfayı ikinci kez sunmaz, yönlendirmez (404).
    foreach (['/About/', '/About', '//about//'] as $spelling) {
        $response = app()->handle(Request::create($spelling));

        expect($response->getStatusCode())->toBe(404)->and($response->headers->has('Location'))->toBeFalse();
    }

    // Eski ana dil önekli adres artık yoktur: ana dilde `/tr/...` düz bir yol parçasıdır.
    $this->get('/tr/about/')->assertNotFound();
});
