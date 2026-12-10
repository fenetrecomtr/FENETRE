<?php

namespace App\Filament\Resources\Licensing\Licenses\Pages;

use App\Filament\Actions\Licensing\ChannelInput;
use App\Filament\Resources\Licensing\Licenses\LicenseResource;
use App\Models\Customer;
use App\Models\License;
use App\Models\Plan;
use App\Services\Licensing\LicenseIssuer;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Lisans oluşturma: anahtar formdan değil `LicenseIssuer` servisinden gelir. Anahtar bildirime yazılmaz;
 * yönetici lisans sayfasından "Anahtarı Göster" eylemiyle görür.
 */
class CreateLicense extends CreateRecord
{
    protected static string $resource = LicenseResource::class;

    /** Müşteri sekmesinden gelinirse (`?customer=<public_id>`) müşteri önceden seçilir. */
    public function mount(): void
    {
        parent::mount();

        $publicId = request()->query('customer');
        $customer = is_string($publicId) ? Customer::query()->where('public_id', $publicId)->first() : null;

        if ($customer !== null) {
            $this->form->fill(['customer_id' => $customer->getKey()]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        $customer = Customer::query()->findOrFail((int) $data['customer_id']);
        $plan = Plan::query()->findOrFail((int) $data['plan_id']);
        $channel = ChannelInput::from($data['update_channel'] ?? null);
        unset($data['customer_id'], $data['plan_id'], $data['update_channel']);

        return app(LicenseIssuer::class)->issue($customer, $plan, $data, $channel);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('license_panel.created.title'))
            ->body(__('license_panel.created.body'));
    }

    protected function getRedirectUrl(): string
    {
        /** @var License $license */
        $license = $this->getRecord();

        return LicenseResource::getUrl('view', ['record' => $license]);
    }
}
