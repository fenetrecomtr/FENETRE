<?php

namespace App\Services\Monitoring\Status;

use App\Models\Monitoring\Component;
use App\Services\Monitoring\Status\Checks\LicenseApiCheck;
use App\Services\Monitoring\Status\Checks\SupportCheck;
use App\Services\Monitoring\Status\Checks\UpdateDeliveryCheck;
use App\Services\Monitoring\Status\Checks\WebsiteCheck;

/**
 * Ürünün kendi dört hizmetini (lisans API'si, güncelleme dağıtımı, web sitesi, destek) bileşen olarak tanımlar.
 * Yalnız hiç bileşen yokken çalışır; yönetici sonradan silerse ya da yeniden adlandırırsa değişikliğine dokunmaz.
 */
final class DefaultComponents
{
    /** @var array<string, class-string> anahtar => iç denetim */
    private const DEFINITIONS = [
        'license_api' => LicenseApiCheck::class,
        'update_delivery' => UpdateDeliveryCheck::class,
        'website' => WebsiteCheck::class,
        'support' => SupportCheck::class,
    ];

    /** Bileşen yoksa varsayılanları ekler; eklenen sayıyı döndürür. */
    public function ensure(): int
    {
        if (Component::query()->exists()) {
            return 0;
        }

        $sort = 0;

        foreach (self::DEFINITIONS as $key => $check) {
            $component = new Component([
                'key' => $key,
                'group_key' => 'platform',
                'sort' => ++$sort * 10,
                'is_public' => true,
                'check_class' => $check,
            ]);

            foreach (array_keys((array) config('locales.supported')) as $locale) {
                $component->setTranslation('name', $locale, (string) __('monitoring_status.components.'.$key.'.name', [], $locale));
                $component->setTranslation('description', $locale, (string) __('monitoring_status.components.'.$key.'.description', [], $locale));
            }

            $component->save();
        }

        return count(self::DEFINITIONS);
    }
}
