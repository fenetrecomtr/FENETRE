<?php

namespace App\Services\Comms\Preferences;

use App\Enums\Comms\NotificationCategory;

/**
 * İmzalı tercih bağlantısının çözülmüş içeriği: tercihin kime (müşteri ya da iletişim kişisi) ait olduğu,
 * isteğe bağlı olarak tek bir kategoriyle (tek tıkla çıkış bağlantısı) sınırlanıp sınırlanmadığı ve sayfa dili.
 */
final readonly class PreferenceTarget
{
    public function __construct(
        public string $contactType,
        public int $contactId,
        public ?NotificationCategory $category,
        public string $locale,
    ) {}
}
