<?php

namespace App\Support\Seo;

/**
 * `SeoEpoch` sayacının istek (kuyruk işinde iş) kapsamlı bellek kopyası. Kapsamlı servis olarak kaydedilir
 * (`SiteSeoServiceProvider`): her istekte ve her kuyruk işinden önce çerçeve sıfırlar, böylece uzun ömürlü süreçte
 * sayaç bayatlamaz.
 */
final class SeoEpochMemo
{
    public ?int $value = null;
}
