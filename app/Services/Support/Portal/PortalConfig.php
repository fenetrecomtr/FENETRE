<?php

namespace App\Services\Support\Portal;

/** `config/support.php` içindeki portal ayarlarına tipli erişim (tek okuma noktası). */
final class PortalConfig
{
    public function tokenTtlDays(): int
    {
        return max(1, (int) config('support.portal.token_ttl_days', 30));
    }

    public function lookupTtlHours(): int
    {
        return max(1, (int) config('support.portal.lookup_ttl_hours', 24));
    }

    public function lookupWindowDays(): int
    {
        return max(1, (int) config('support.portal.lookup_window_days', 90));
    }

    public function csatTtlDays(): int
    {
        return max(1, (int) config('support.portal.csat_ttl_days', 30));
    }

    public function minFillSeconds(): int
    {
        return max(0, (int) config('support.portal.min_fill_seconds', 3));
    }

    public function subjectMaxLength(): int
    {
        return (int) config('support.portal.subject_max_length', 190);
    }

    public function bodyMaxLength(): int
    {
        return (int) config('support.portal.body_max_length', 10000);
    }

    /** Dosya doğrulama kuralının kilobayt sınırı (boyut sınırı e-posta hattıyla ortaktır). */
    public function maxAttachmentKilobytes(): int
    {
        return (int) floor((int) config('support.inbound.attachments.max_bytes') / 1024);
    }

    public function maxAttachments(): int
    {
        return (int) config('support.portal.max_attachments', 5);
    }

    public function suggestionMinLength(): int
    {
        return (int) config('support.portal.suggestions.min_length', 4);
    }

    public function suggestionLimit(): int
    {
        return (int) config('support.portal.suggestions.limit', 5);
    }

    /** Adlandırılmış oran sınırı değeri (bkz. `support.portal.limits`). */
    public function limit(string $key): int
    {
        return max(1, (int) config('support.portal.limits.'.$key, 5));
    }
}
