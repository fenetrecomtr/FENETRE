<?php

use App\Services\Comms\Sms\SmsRouter;
use App\Services\Comms\Transport\SmsGatewayManager;

/*
| `auto` sürücüsünde numaranın ülke koduna göre sağlayıcı: TR -> NetGSM, yurt dışı -> Twilio; tek sağlayıcı varsa hepsi ona.
*/

function smsProviders(bool $netgsm, bool $twilio): void
{
    config([
        'comms.sms.default_driver' => 'auto',
        'comms.sms.routes' => ['90' => 'netgsm'],
        'comms.sms.international_driver' => 'twilio',
        'comms.sms.netgsm' => $netgsm ? ['usercode' => 'u', 'password' => 'p', 'header' => 'H'] : [],
        'comms.sms.twilio' => $twilio ? ['account_sid' => 'AC1', 'password' => 't', 'from' => '+15005550006'] : [],
    ]);
    app(SmsGatewayManager::class)->flush();
}

it('routes Turkish numbers to NetGSM and foreign numbers to Twilio', function () {
    smsProviders(netgsm: true, twilio: true);
    $router = app(SmsRouter::class);

    expect($router->route('+905321112233'))->toBe('netgsm')
        ->and($router->route('+4915112345678'))->toBe('twilio')
        ->and($router->route('+31612345678'))->toBe('twilio')
        ->and($router->route('+33612345678'))->toBe('twilio');
});

it('sends everything to the only configured provider', function () {
    smsProviders(netgsm: false, twilio: true);
    expect(app(SmsRouter::class)->route('+905321112233'))->toBe('twilio');

    smsProviders(netgsm: true, twilio: false);
    expect(app(SmsRouter::class)->route('+4915112345678'))->toBe('netgsm');
});

it('falls back to the log driver when nothing is configured', function () {
    smsProviders(netgsm: false, twilio: false);

    expect(app(SmsRouter::class)->route('+905321112233'))->toBe('log')
        ->and(app(SmsGatewayManager::class)->driverFor('+905321112233')->name())->toBe('log');
});

it('resolves the gateway by number through the manager and keeps a fixed driver unrouted', function () {
    smsProviders(netgsm: true, twilio: true);
    $manager = app(SmsGatewayManager::class);

    expect($manager->driverFor('+4915112345678')->name())->toBe('twilio')
        ->and($manager->driverFor('+905321112233')->name())->toBe('netgsm')
        ->and($manager->driver()->name())->toBe('netgsm');

    config(['comms.sms.default_driver' => 'twilio']);

    expect($manager->driverFor('+905321112233')->name())->toBe('twilio');
});
