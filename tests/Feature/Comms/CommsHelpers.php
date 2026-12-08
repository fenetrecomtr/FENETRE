<?php

use App\Contracts\Comms\MailTransport;
use App\Models\Customer;
use App\Services\Comms\Transport\MailEnvelope;
use App\Services\Comms\Transport\MailTransportManager;
use App\Services\Comms\Transport\TransportResult;

/*
| İletişim testlerinin ortak yardımcıları. Dış ağa çıkılmaz: e-posta, zarfları belleğe yazan sahte taşıyıcıyla yakalanır.
*/

/** Yakalanan e-posta zarflarını tutan sahte taşıyıcıyı tek sürücü olarak kaydeder. */
function commsCaptureMail(): ArrayObject
{
    $captured = new ArrayObject;

    $transport = new class($captured) implements MailTransport
    {
        public function __construct(private readonly ArrayObject $captured) {}

        public function name(): string
        {
            return 'capture';
        }

        public function send(MailEnvelope $envelope): TransportResult
        {
            $this->captured->append($envelope);

            return TransportResult::accepted('capture', 'capture-'.count($this->captured));
        }
    };

    app(MailTransportManager::class)->register('capture', fn () => $transport);
    config(['comms.mail.transports' => ['capture'], 'comms.mail.suppress_in_non_production' => false]);

    return $captured;
}

/** Her gönderimde verilen sonucu döndüren sürücü: yedekli gönderim ve hata sınıflandırma testleri için. */
function commsFakeTransport(string $name, callable $result): void
{
    $transport = new class($name, $result) implements MailTransport
    {
        public function __construct(private readonly string $label, private readonly mixed $result) {}

        public function name(): string
        {
            return $this->label;
        }

        public function send(MailEnvelope $envelope): TransportResult
        {
            return ($this->result)($this->label);
        }
    };

    app(MailTransportManager::class)->register($name, fn () => $transport);
}

function commsCustomer(array $attributes = []): Customer
{
    return Customer::query()->create([
        'type' => 'organization',
        'name' => 'Örnek Ltd.',
        'email' => 'musteri@example.com',
        'phone' => '0532 111 22 33',
        'locale' => 'tr',
        ...$attributes,
    ]);
}

/** Verilen sürücüleri sırayla deneyen yedekli düzeni kurar (üretim dışı bastırmayı kapatır). */
function commsUseTransports(array $names): void
{
    config(['comms.mail.transports' => $names, 'comms.mail.suppress_in_non_production' => false]);
}
