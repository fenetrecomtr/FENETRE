<?php

namespace App\Livewire\Support\Concerns;

/**
 * Cloudflare Turnstile belirteci tek kullanımlıktır: gönderim hangi nedenle başarısız olursa olsun eski belirteç atılır ve
 * tarayıcıdaki bileşene yenisini üretmesi bildirilir (`support-turnstile-reset`; dinleyen `site-support.js`). Aksi halde ikinci
 * deneme tüketilmiş belirteçle gider ve doğrulama sonsuza dek başarısız olurdu.
 */
trait ResetsTurnstile
{
    /** Cloudflare Turnstile belirteci (bileşen yazar; anahtar yoksa doğrulama kapalıdır). */
    public string $turnstileToken = '';

    protected function resetTurnstile(): void
    {
        $this->turnstileToken = '';
        $this->dispatch('support-turnstile-reset');
    }
}
