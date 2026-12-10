<?php

use App\Services\Comms\Drivers\NetgsmGateway;
use App\Services\Comms\Drivers\TwilioGateway;
use App\Services\Comms\Transport\SmsFailure;

/*
| SMS sürücü hataları dil-nötr kodla saklanır ve panelde okuyanın diline çevrilir; tanınmayan metin aynen kalır.
*/

it('translates a stored failure into the requested language', function () {
    $stored = SmsFailure::encode(SmsFailure::REJECTED, ['provider' => 'NetGSM', 'code' => '30']);

    expect(SmsFailure::describe($stored, 'en'))->toBe('NetGSM rejected the message (code 30).')
        ->and(SmsFailure::describe($stored, 'tr'))->toBe('NetGSM mesajı reddetti (kod 30).')
        ->and(SmsFailure::describe($stored, 'de'))->not->toBe(SmsFailure::describe($stored, 'en'));
});

it('translates setting names and keeps unknown text untouched', function () {
    $missing = SmsFailure::encode(SmsFailure::MISSING_SETTING, ['provider' => 'Twilio', 'setting' => 'account_sid']);

    expect(SmsFailure::describe($missing, 'en'))->toBe('Twilio: Account SID is not set.')
        ->and(SmsFailure::describe('Eski kayıt metni', 'en'))->toBe('Eski kayıt metni')
        ->and(SmsFailure::describe('sms.unknown {"a":"b"}', 'en'))->toBe('sms.unknown {"a":"b"}')
        ->and(SmsFailure::describe(null))->toBeNull();
});

it('reports missing driver settings as language-neutral failures', function () {
    $problems = [...(new TwilioGateway([]))->validateConfiguration(), ...(new NetgsmGateway([]))->validateConfiguration()];

    expect($problems)->toHaveCount(6)->each->toStartWith('sms.missing_setting ');
});
