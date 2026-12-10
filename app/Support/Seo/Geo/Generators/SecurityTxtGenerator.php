<?php

namespace App\Support\Seo\Geo\Generators;

use App\Support\Seo\Data\TextFileContext;
use App\Support\Seo\Geo\SecurityTxtExpiry;
use App\Support\Seo\Geo\Validation\SecurityContactRule;
use App\Support\Seo\Text;

/**
 * security.txt (RFC 9116): Contact ve Expires zorunlu; alan sırası sabittir.
 * Eksik zorunlu alanlar için satır yazılmaz; tüm değerler tek satıra indirilir; doğrulama panel formunda SecurityTxtValidator ile yapılır.
 */
final class SecurityTxtGenerator implements TextFileGenerator
{
    public function generate(TextFileContext $context): string
    {
        $site = $context->site;
        $seo = $site->seo;
        $lines = [];

        // Biçimi geçersiz (şema dışı, satır sonu içeren) iletişim değerleri yayımlanmaz.
        foreach ($seo->security_contacts as $contact) {
            if (SecurityContactRule::isValid((string) $contact)) {
                $lines[] = 'Contact: '.Text::singleLine(self::contactUri((string) $contact));
            }
        }

        // Yayın denetimiyle aynı an: tarih, günün sonu olarak yorumlanır (geçersiz tarihte satır yazılmaz).
        $expiresAt = (new SecurityTxtExpiry($seo))->expiresAt();

        if ($expiresAt !== null) {
            $lines[] = 'Expires: '.$expiresAt->utc()->format('Y-m-d\TH:i:s\Z');
        }

        $optional = [
            'Encryption' => $seo->security_encryption,
            'Acknowledgments' => $seo->security_acknowledgments,
            'Preferred-Languages' => implode(', ', $seo->security_preferred_languages),
            'Canonical' => $site->url('.well-known/security.txt'),
            'Policy' => $seo->security_policy,
            'Hiring' => $seo->security_hiring,
            'CSAF' => $seo->security_csaf,
        ];

        foreach ($optional as $field => $value) {
            if (filled($value)) {
                $lines[] = $field.': '.Text::singleLine((string) $value);
            }
        }

        return implode("\n", $lines);
    }

    /** E-posta adreslerine mailto:, çıplak telefon numaralarına (boşluksuz) tel: ekler; URI'ler olduğu gibi kalır. */
    public static function contactUri(string $contact): string
    {
        $contact = trim($contact);

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $contact)) {
            return $contact;
        }

        if (str_contains($contact, '@')) {
            return 'mailto:'.$contact;
        }

        // RFC 3966: telefon URI'sinde boşluk bulunmaz.
        return 'tel:'.preg_replace('/\s+/', '', $contact);
    }
}
