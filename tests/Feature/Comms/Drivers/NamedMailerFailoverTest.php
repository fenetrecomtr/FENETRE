<?php

use App\Services\Comms\Drivers\CommsDriverRegistrar;
use App\Services\Comms\Drivers\NamedMailerTransport;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\TransportResult;
use Illuminate\Support\Facades\Mail;

require_once __DIR__.'/../CommsHelpers.php';

function envelope(): MailEnvelope
{
    return new MailEnvelope('ada@example.com', 'Konu', '<p>Merhaba</p>', 'Merhaba', 'ref-1', ['X-Message-Ref' => 'ref-1']);
}

it('registers every configured mailer as a failover candidate', function () {
    config(['mail.mailers.backup_smtp' => ['transport' => 'array']]);
    $manager = new MailTransportManager;

    CommsDriverRegistrar::mail($manager);

    expect($manager->driver('mailer:backup_smtp')->name())->toBe('mailer:backup_smtp');
});

it('falls over from a failing primary to a named mailer and reports the failed driver', function () {
    config(['mail.mailers.backup' => ['transport' => 'array']]);
    $manager = app(MailTransportManager::class);
    CommsDriverRegistrar::mail($manager);
    commsFakeTransport('primary', fn (string $name) => TransportResult::temporaryFailure($name, 'smtp connection refused'));
    commsUseTransports(['primary', NamedMailerTransport::PREFIX.'backup']);

    $result = $manager->send(envelope());

    expect($result->accepted)->toBeTrue()
        ->and($result->driver)->toBe('mailer:backup')
        ->and($result->failedDrivers)->toBe(['primary']);
    expect(Mail::mailer('backup')->getSymfonyTransport()->messages())->toHaveCount(1);
});

it('does not fail over on a permanent rejection', function () {
    $manager = app(MailTransportManager::class);
    commsFakeTransport('first', fn (string $name) => TransportResult::permanentFailure($name, '550 no such user'));
    commsFakeTransport('second', fn (string $name) => TransportResult::accepted($name, 'x'));
    commsUseTransports(['first', 'second']);

    $result = $manager->send(envelope());

    expect($result->permanent)->toBeTrue()->and($result->driver)->toBe('first');
});
