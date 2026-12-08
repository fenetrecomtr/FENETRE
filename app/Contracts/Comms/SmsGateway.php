<?php

namespace App\Contracts\Comms;

use App\Services\Comms\Transport\DeliveryReport;
use App\Services\Comms\Transport\SmsMessage;
use App\Services\Comms\Transport\SmsResult;
use Illuminate\Http\Request;

/**
 * SMS sağlayıcı sözleşmesi. Her sağlayıcı (NetGSM, Twilio ...) bu arayüzü uygular; çağıran taraf sağlayıcıyı bilmez.
 * Teslim raporu sağlayıcıya göre ya bize itilir (`supportsPush`, `parseCallback`) ya da biz çekeriz (`fetchReports`).
 */
interface SmsGateway
{
    public function name(): string;

    public function send(SmsMessage $message): SmsResult;

    /** Sağlayıcı teslim raporunu webhook ile mi gönderiyor? */
    public function supportsPush(): bool;

    /**
     * Rapor çeken sağlayıcılarda sağlayıcı kimliklerinin güncel durumları.
     *
     * @param  list<string>  $providerIds
     * @return list<DeliveryReport>
     */
    public function fetchReports(array $providerIds): array;

    /** Sağlayıcının webhook çağrısını doğrulayıp rapora çevirir; geçersiz/tanınmayan çağrıda null. */
    public function parseCallback(Request $request): ?DeliveryReport;

    /** Kalan bakiye (ondalık metin); sağlayıcı desteklemiyorsa null. */
    public function balance(): ?string;

    /**
     * Yapılandırma eksiklerinin açıklamaları (boş liste = yapılandırma geçerli); ayar sayfasındaki "Bağlantıyı Sına" kullanır.
     *
     * @return list<string>
     */
    public function validateConfiguration(): array;
}
