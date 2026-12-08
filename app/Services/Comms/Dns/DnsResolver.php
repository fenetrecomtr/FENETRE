<?php

namespace App\Services\Comms\Dns;

/** DNS sorgusu soyutlaması: ağ çağrısı yalnız gerçek uygulamada yapılır, testler sahte çözücü verir. */
interface DnsResolver
{
    /**
     * Ana makinenin TXT kayıtları (parçalı kayıtlar birleştirilmiş); kayıt yoksa ya da sorgu başarısızsa boş liste.
     *
     * @return list<string>
     */
    public function txt(string $host): array;
}
