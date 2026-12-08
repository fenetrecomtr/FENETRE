<?php

namespace App\Policies;

/** Şablon sürümleri: şablon görüntüleme iznine bağlı, salt okunur (geri yükleme şablon güncelleme izniyle yeni sürüm yazar). */
class CommsTemplateVersionPolicy extends ReadOnlyPermissionPolicy
{
    protected function group(): string
    {
        return 'message_templates';
    }
}
