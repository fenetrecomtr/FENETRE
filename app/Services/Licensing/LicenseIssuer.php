<?php

namespace App\Services\Licensing;

use App\Models\Customer;
use App\Models\License;
use App\Models\Plan;
use App\Services\Licensing\Release\ReleaseChannel;
use Illuminate\Database\UniqueConstraintViolationException;

/** Lisans oluşturma ve anahtar yenileme. `key`/`key_hash` yalnızca bu serviste yazılır. */
final class LicenseIssuer
{
    /** Anahtar özeti çakışırsa (pratikte imkânsız) yeniden deneme sayısı. */
    private const MAX_ATTEMPTS = 3;

    public function __construct(
        private readonly LicenseKeyGenerator $keys,
        private readonly LicenseOptions $options,
    ) {}

    /**
     * Yeni lisans üretir.
     *
     * @param  array<string, mixed>  $attributes  `License::$fillable` alanları (örn. expires_at, grace_days, notes).
     * @param  ReleaseChannel|null  $channel  Güncelleme kanalı; verilmezse model varsayılanı (kararlı) kalır.
     */
    public function issue(Customer $customer, Plan $plan, array $attributes = [], ?ReleaseChannel $channel = null): License
    {
        return $this->withFreshKey(function (string $key) use ($customer, $plan, $attributes, $channel): License {
            $license = new License($attributes);
            $license->customer_id = $customer->getKey();
            $license->plan_id = $plan->getKey();
            $license->max_activations = $attributes['max_activations'] ?? $this->options->defaultMaxActivations();
            $license->issued_at ??= now();

            if ($channel !== null) {
                $license->update_channel = $channel->value;
            }

            $this->assignKey($license, $key);
            $license->save();

            return $license;
        });
    }

    /** Lisansa yeni anahtar verir; eski anahtar geçersiz olur, mevcut alan adı bağları korunur. */
    public function rotateKey(License $license): License
    {
        return $this->withFreshKey(function (string $key) use ($license): License {
            $this->assignKey($license, $key);
            $license->save();

            return $license;
        });
    }

    private function assignKey(License $license, string $key): void
    {
        $license->forceFill([
            'key' => $key,
            'key_hash' => $this->keys->hash($key),
            'key_hint' => $this->keys->hint($key),
        ]);
    }

    /**
     * @template T
     *
     * @param  callable(string): T  $persist
     * @return T
     */
    private function withFreshKey(callable $persist): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $persist($this->keys->generate());
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= self::MAX_ATTEMPTS) {
                    throw $exception;
                }
            }
        }
    }
}
