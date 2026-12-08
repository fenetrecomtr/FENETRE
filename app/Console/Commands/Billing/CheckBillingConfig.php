<?php

namespace App\Console\Commands\Billing;

use App\Enums\Billing\GatewayKey;
use App\Services\Billing\Checkout\CheckoutReadiness;
use App\Services\Billing\Checkout\TurnstileVerifier;
use App\Services\Billing\Gateways\GatewayRouter;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use LogicException;

#[Signature('billing:check-config')]
#[Description('Ödeme sağlayıcısı anahtarlarını, canlı/test modu uyumunu, yasal sayfa bağlantılarını ve yönlendirme kökenini denetler (anahtar değerini yazdırmaz)')]
class CheckBillingConfig extends Command
{
    public function handle(GatewayRouter $gateways, TurnstileVerifier $turnstile, CheckoutReadiness $readiness): int
    {
        $problems = [];

        foreach (array_keys((array) config('billing.gateway_routes')) as $key) {
            if (! $gateways->available((string) $key)) {
                $problems[] = __('billing_gateways.config.unavailable', ['gateway' => $key]);

                continue;
            }

            foreach ($this->required((string) $key) as $path) {
                if (config($path) === null || config($path) === '') {
                    $problems[] = __('billing_gateways.config.missing', ['gateway' => $key, 'key' => $path]);
                }
            }

            try {
                $gateways->forKey(GatewayKey::from((string) $key));
            } catch (LogicException $exception) {
                $problems[] = $exception->getMessage();
            }
        }

        if ($turnstile->misconfigured()) {
            $problems[] = __('billing_gateways.config.turnstile_missing');
        }

        array_push($problems, ...$readiness->problems());

        foreach ($problems as $problem) {
            $this->error($problem);
        }

        $problems === [] && $this->info(__('billing_gateways.config.ok'));

        return $problems === [] ? self::SUCCESS : self::FAILURE;
    }

    /** @return list<string> Sağlayıcının zorunlu yapılandırma anahtarları. */
    private function required(string $key): array
    {
        return match ($key) {
            'stripe' => ['billing.gateways.stripe.secret_key', 'billing.gateways.stripe.webhook_secret'],
            'iyzico' => ['billing.gateways.iyzico.api_key', 'billing.gateways.iyzico.secret_key', 'billing.gateways.iyzico.base_url'],
            default => [],
        };
    }
}
