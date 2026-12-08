<?php

namespace App\Enums\Comms;

/** Bildirimin kime gittiği: kitle, alıcıların nasıl çözümleneceğini ve hangi kanalların açık olacağını belirler. */
enum Audience: string
{
    /** Yönetim paneli kullanıcıları; rol/izin ve bildirim matrisiyle çözülür. */
    case Staff = 'staff';

    /** Müşteri kaydı (birincil iletişim kişisi, yoksa müşteri e-postası). */
    case Customer = 'customer';

    /** Belirli bir müşteri iletişim kişisi (örn. destek talebini açan kişi). */
    case Contact = 'contact';

    /** Olayın doğrudan ilgili olduğu tek kullanıcı (davet edilen, hesabı kilitlenen); çağıran açıkça verir. */
    case User = 'user';

    public function label(): string
    {
        return __('comms.audiences.'.$this->value);
    }
}
