<?php

namespace App\Filament\Actions\Licensing;

use App\Enums\Comms\NotificationEvent;
use App\Models\License;
use App\Models\Module;
use App\Services\Comms\NotificationDispatcher;

/**
 * Lisans panelinde yapılan işlemlerin bildirim olaylarını yayar. Kanal, tercih ve bastırma kararları
 * `NotificationDispatcher` içindedir; burada yalnızca olay ve şablon değişkenleri hazırlanır.
 */
final class LicenseNotifier
{
    public function __construct(private readonly NotificationDispatcher $dispatcher) {}

    public function suspended(License $license, string $reason): void
    {
        $this->send(NotificationEvent::LicenseSuspended, $license, ['reason' => $reason], 'suspended');
    }

    public function revoked(License $license, string $reason): void
    {
        $this->send(NotificationEvent::LicenseRevoked, $license, ['reason' => $reason], 'revoked');
    }

    public function moduleGranted(License $license, Module $module): void
    {
        $this->send(NotificationEvent::LicenseModuleGranted, $license, ['module.name' => (string) $module->name], 'module-granted-'.$module->getKey());
    }

    /**
     * @param  array<string, string>  $data
     */
    private function send(NotificationEvent $event, License $license, array $data, string $dedupe): void
    {
        $customer = $license->customer;

        $this->dispatcher->dispatch($event, [
            'customer' => $customer,
            'subject' => $license,
            'data' => $data + ['customer.name' => (string) $customer?->name, 'license.hint' => $license->key_hint],
            'dedupe' => $dedupe.'-'.$license->public_id.'-'.now()->timestamp,
            'triggered_by' => auth()->id(),
        ]);
    }
}
