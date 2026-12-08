<?php

namespace App\Policies;

/**
 * Dağıtım kayıtları: yalnız görüntülenir; kayıtları sunucu betikleri yazar, panelden değiştirilemez ve silinemez.
 * Ayrı bir `deployments.view` izni tanımlanana dek sağlık görüntüleme izni (`system_health.view`) kullanılır;
 * tek değişim noktası bu sınıfın `group()` metodudur.
 */
class DeploymentPolicy extends ReadOnlyPermissionPolicy
{
    protected function group(): string
    {
        return 'system_health';
    }
}
