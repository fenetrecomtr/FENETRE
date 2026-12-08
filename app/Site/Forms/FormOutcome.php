<?php

namespace App\Site\Forms;

use App\Enums\Cms\FormKey;

/**
 * Reddedilen bir form gönderiminin sayfaya taşınan durumu: girilen değerler, alan hataları, üst bildirim ve formu
 * yeniden gönderebilmek için taze belirteç. Genel site oturumsuz olduğundan durum çerezde/oturumda değil, yalnız o isteğin
 * özniteliklerinde (`FormOutcomes`) yaşar ve hiçbir yerde saklanmaz.
 */
final readonly class FormOutcome
{
    /**
     * @param  FormKey  $form  Hatalı gönderilen form.
     * @param  array<string, string>  $old  Girilen değerler (belirteç, parola ve doğrulama yanıtı hariç).
     * @param  array<string, list<string>>  $errors  Alan => hata iletileri.
     * @param  string|null  $notice  Formun üstünde gösterilen genel ileti.
     * @param  string  $token  Yeniden gönderim için taze, tek kullanımlık belirteç.
     */
    public function __construct(
        public FormKey $form,
        public array $old,
        public array $errors,
        public ?string $notice,
        public string $token,
    ) {}
}
