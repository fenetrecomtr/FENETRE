<?php

namespace App\Enums\Comms;

/** Bir bildirimin ulaşabileceği kanallar. */
enum MessageChannel: string
{
    /** Panel içi bildirim (Laravel `notifications` tablosu, Filament zili). */
    case Database = 'database';

    /** Reverb ile canlı yayın; her zaman `database` ile birlikte çalışır, ayrı şablonu yoktur. */
    case Broadcast = 'broadcast';

    case Mail = 'mail';

    case Sms = 'sms';

    /** Şablonu olan kanallar; yayın kanalı `database` şablonunu kullanır. */
    public function templateChannel(): self
    {
        return $this === self::Broadcast ? self::Database : $this;
    }

    /** Gönderim günlüğüne (`comms_outbound_messages`) yazılan, dış ağa çıkan kanal mı? */
    public function isOutbound(): bool
    {
        return in_array($this, [self::Mail, self::Sms], true);
    }

    public function label(): string
    {
        return __('comms.channels.'.$this->value);
    }
}
