<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;

/**
 * Hatalı gönderimin durumunu (`FormOutcome`) o isteğin özniteliklerinde taşır. Sayfa bir blok eşleyicisi ya da işleyici
 * üzerinden çizilirken form bileşeni buradan okur; böylece çizim hattı (işleyici, blok, görünüm) form durumunu bilmek
 * zorunda kalmadan hatalı gönderimi aynı sayfada yeniden gösterebilir.
 *
 * Durum yalnız istek ömrü boyunca yaşar: oturum, çerez ya da önbellek kullanılmaz (genel site çerezsizdir).
 */
final class FormOutcomes
{
    /*
     * Okuma ve yazma hep uygulamanın GEÇERLİ isteği (`request()`) üzerindendir: `FormRequest` isteğin kopyasıdır ve
     * görünüm çizilirken konteynerdeki istek kullanılır; iki taraf aynı nesneyi görmelidir.
     */

    private const OUTCOME = 'site.form_outcome';

    private const RENDERED = 'site.form_rendered';

    /** Bu istekte yeniden çizilecek hatalı gönderimi kaydeder. */
    public function remember(FormOutcome $outcome): void
    {
        request()->attributes->set(self::OUTCOME, $outcome);
    }

    /** Bu istekteki hatalı gönderim, verilen form türüne aitse; değilse null. */
    public function for(FormKey $form): ?FormOutcome
    {
        $outcome = request()->attributes->get(self::OUTCOME);

        return $outcome instanceof FormOutcome && $outcome->form === $form ? $outcome : null;
    }

    /** Form bileşeni çizildi: sayfada hatalı formun görünür olduğunu işaretler. */
    public function markRendered(FormKey $form): void
    {
        if ($this->for($form) !== null) {
            request()->attributes->set(self::RENDERED, true);
        }
    }

    /** Hatalı gönderilen form, son çizimde sayfada yer aldı mı? */
    public function wasRendered(): bool
    {
        return request()->attributes->get(self::RENDERED) === true;
    }

    /** Çizim denemesini sıfırlar (bir sayfada form çıkmadıysa başka sayfa denenir). */
    public function resetRendered(): void
    {
        request()->attributes->remove(self::RENDERED);
    }
}
