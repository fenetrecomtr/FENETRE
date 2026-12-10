<?php

namespace App\Services\Ops\Deploy;

use RuntimeException;

/**
 * Dağıtım işlemleri (sürüm geçişi, paketleme, kayıt) iş kuralı hatası.
 *
 * `reason` kısa bir kod'dur (`ops_deploy.failures.<kod>`); metin komutu çalıştıran kişinin dilinde, gösterim anında
 * `translated()` ile üretilir. `getMessage()` ise dilden bağımsız (kod + parametreler) kalır ve günlüğe/teste uygundur.
 */
final class DeployException extends RuntimeException
{
    /** @param  array<string, scalar>  $parameters  Çeviri metnindeki `:isim` yer tutucularının değerleri */
    private function __construct(public readonly string $reason, public readonly array $parameters = [])
    {
        parent::__construct($parameters === [] ? $reason : $reason.' '.json_encode($parameters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** @param  array<string, scalar>  $parameters */
    public static function because(string $reason, array $parameters = []): self
    {
        return new self($reason, $parameters);
    }

    /** Hata metnini etkin arayüz/komut dilinde döndürür. */
    public function translated(): string
    {
        return __('ops_deploy.failures.'.$this->reason, $this->parameters);
    }
}
