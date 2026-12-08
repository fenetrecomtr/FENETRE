<?php

namespace App\Site\Publishing\Events;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * İçerik bir dilde yayına girdi (ya da yayımlı içeriğin yolu/içeriği değişti). Arama dizini, IndexNow ve
 * sayfa önbelleği ısıtıcısı gibi sonraki aşamalar bu olayı dinler; olay işlem tamamlandıktan sonra gönderilir.
 */
final class ContentPublished
{
    use Dispatchable;

    public function __construct(public readonly Model $content, public readonly string $locale) {}
}
