<?php

namespace App\Services\Support\Inbound;

/**
 * Alıcı sunucunun `Authentication-Results` başlığının (RFC 8601) gönderen kimliği açısından özeti.
 *
 * Yalnız ilk başlık (kendi sunucumuzun eklediği) okunur. Başlıktaki `authserv-id` yapılandırmadaki güvenilir listede
 * değilse (liste doluysa) başlık yok sayılır; sahte bir sunucunun yazdığı "pass" kimlik kanıtı olmaz.
 * "Hizalı geçiş": DMARC geçti (ve `header.from` verildiyse `From` alan adıyla aynı kuruma ait), ya da SPF/DKIM geçti VE doğruladığı alan adı `From` alan adıyla aynı kuruma ait.
 * Hizalanmamış bir `spf=pass` (saldırganın kendi alan adı) kimlik sayılmaz.
 */
final readonly class AuthenticationResults
{
    /**
     * @param  list<string>  $spfPassDomains  SPF'nin geçtiği `smtp.mailfrom` alan adları
     * @param  list<string>  $dkimPassDomains  DKIM'in geçtiği `header.d` alan adları
     * @param  list<string>  $dmarcPassDomains  DMARC'ın geçtiği `header.from` alan adları (başlık alan adı vermediyse boş)
     */
    private function __construct(
        public bool $present,
        public bool $dmarcPass,
        public bool $dmarcFail,
        public bool $spfFail,
        public bool $dkimFail,
        public array $spfPassDomains,
        public array $dkimPassDomains,
        public array $dmarcPassDomains = [],
    ) {}

    /** @param  list<string>  $trustedServerIds  Boşsa her `authserv-id` kabul edilir. */
    public static function parse(?string $header, array $trustedServerIds = []): self
    {
        $segments = array_map('trim', explode(';', strtolower((string) $header)));
        $serverId = (preg_split('/\s+/', array_shift($segments)) ?: [''])[0];

        if ($header === null || trim($header) === '' || ($trustedServerIds !== [] && ! in_array($serverId, array_map('strtolower', $trustedServerIds), true))) {
            return new self(false, false, false, false, false, [], []);
        }

        $dmarcPass = $dmarcFail = $spfFail = $dkimFail = false;
        $spfDomains = $dkimDomains = $dmarcDomains = [];

        foreach ($segments as $segment) {
            if (preg_match('/^(spf|dkim|dmarc)\s*=\s*([a-z]+)/', $segment, $method) !== 1) {
                continue;
            }

            $passed = $method[2] === 'pass';
            $failed = in_array($method[2], ['fail', 'softfail', 'permerror'], true);

            if ($method[1] === 'dmarc') {
                $dmarcPass = $dmarcPass || $passed;
                $dmarcFail = $dmarcFail || $failed;
                $dmarcDomains[] = $passed ? self::domain($segment, 'header\.from') : null;
            } elseif ($method[1] === 'spf') {
                $spfFail = $spfFail || $failed;
                $spfDomains[] = $passed ? self::domain($segment, 'smtp\.mailfrom') : null;
            } else {
                $dkimFail = $dkimFail || $failed;
                $dkimDomains[] = $passed ? self::domain($segment, 'header\.d') : null;
            }
        }

        return new self(true, $dmarcPass, $dmarcFail, $spfFail, $dkimFail, array_values(array_filter($spfDomains)), array_values(array_filter($dkimDomains)), array_values(array_filter($dmarcDomains)));
    }

    /** Gönderici sahte: DMARC başarısız ya da SPF/DKIM'den biri başarısız olup hiçbiri geçmedi. */
    public function failed(): bool
    {
        if ($this->dmarcPass) {
            return false;
        }

        return $this->dmarcFail || (($this->spfFail || $this->dkimFail) && $this->spfPassDomains === [] && $this->dkimPassDomains === []);
    }

    /** Başlık, `From` adresinin sahibini kanıtlıyor mu (hizalı DMARC/SPF/DKIM geçişi)? */
    public function alignedWith(string $fromEmail): bool
    {
        if (! $this->present || $this->failed()) {
            return false;
        }

        $fromDomain = strtolower((string) substr((string) strrchr($fromEmail, '@'), 1));

        // DMARC, `header.from` alan adını doğrular: başka bir alan adı için verilen geçiş bu `From` adresini kanıtlamaz.
        if ($this->dmarcPass && ($this->dmarcPassDomains === [] || $this->anyAligned($this->dmarcPassDomains, $fromDomain))) {
            return true;
        }

        return $this->anyAligned([...$this->spfPassDomains, ...$this->dkimPassDomains], $fromDomain);
    }

    /** @param  list<string>  $domains */
    private function anyAligned(array $domains, string $fromDomain): bool
    {
        foreach ($domains as $domain) {
            if ($fromDomain !== '' && self::sameOrganisation($domain, $fromDomain)) {
                return true;
            }
        }

        return false;
    }

    /** `property=değer` çiftinden alan adı (`smtp.mailfrom` için `kullanıcı@alan` biçimi de kabul edilir). */
    private static function domain(string $segment, string $property): ?string
    {
        if (preg_match('/'.$property.'\s*=\s*"?([^\s;"]+)/', $segment, $found) !== 1) {
            return null;
        }

        $value = $found[1];

        return str_contains($value, '@') ? substr($value, (int) strrpos($value, '@') + 1) : $value;
    }

    /** Gevşek hizalama: aynı alan adı ya da biri ötekinin alt alan adı. */
    private static function sameOrganisation(string $a, string $b): bool
    {
        return $a === $b || str_ends_with($a, '.'.$b) || str_ends_with($b, '.'.$a);
    }
}
