<?php

namespace App\Services\Support\Portal\Forms;

use App\Jobs\Support\SendLookupLink;
use App\Services\Support\Portal\PortalConfig;
use App\Services\Support\Portal\PortalThrottle;
use App\Services\Support\Portal\PortalTurnstile;

/**
 * "Taleplerimi bul" gönderiminin tek kuralı (Livewire formu ve betiksiz POST yedeği). Güvenilmeyen ya da sınırı aşan gönderim
 * sessizce yok sayılır: çağıran her durumda aynı onayı gösterir (adres tahmin oracle'ı yok).
 */
class LookupSubmission
{
    public function __construct(
        private readonly PortalConfig $config,
        private readonly PortalThrottle $throttle,
        private readonly PortalTurnstile $turnstile,
    ) {}

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['email' => ['required', 'email:rfc', 'max:190']];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['email' => __('support_portal.form.fields.email')];
    }

    public function submit(string $email, string $website, int $renderedAt, string $turnstileToken, string $ip): void
    {
        $email = mb_strtolower(trim($email));
        $trusted = $website === ''
            && now()->getTimestamp() - $renderedAt >= $this->config->minFillSeconds()
            && $this->turnstile->passes($turnstileToken, $ip);

        if ($trusted
            && $this->throttle->allow('lookup-ip', $ip, $this->config->limit('lookup_per_ip_hour'), 3600)
            && $this->throttle->allow('lookup-email', $email, $this->config->limit('lookup_per_email_hour'), 3600)) {
            // Arama ve gönderim kuyrukta yapılır: yanıt süresi adresin kayıtlı olup olmadığını sızdırmaz.
            SendLookupLink::dispatch($email, app()->getLocale());
        }
    }
}
