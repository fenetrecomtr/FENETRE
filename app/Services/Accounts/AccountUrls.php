<?php

namespace App\Services\Accounts;

use App\Site\Routing\SiteUrlPolicy;
use App\Support\Ops\ConfiguredUrl;
use Illuminate\Http\Request;

/**
 * Hesap ekranlarının adresleri: dile özel parça (`config/accounts.php`), sitenin URL şeması (`SiteUrlPolicy`) ve sonda `/`.
 * Çerçevenin adres üreticisi sondaki eğik çizgiyi kırptığından adresler burada kurulur; yönlendirmeler
 * `redirect()->away()` ile verilir.
 */
final class AccountUrls
{
    /** Ekran anahtarları; adres parçaları `config('accounts.slugs')` altındadır. */
    public const PAGES = ['login', 'register', 'forgot', 'reset', 'verify', 'two-factor', 'logout'];

    public function __construct(private readonly SiteUrlPolicy $policy) {}

    public function slug(string $page, string $locale): string
    {
        return (string) config("accounts.slugs.{$page}.{$locale}", config("accounts.slugs.{$page}.en"));
    }

    /** Site yolu: `/giris/`, `/en/login/`. `$tail` parçadan sonraki yoldur (jeton, hesap kimliği). */
    public function path(string $page, ?string $locale = null, string $tail = ''): string
    {
        $locale = $this->locale($locale);

        return $this->policy->path($locale, $this->slug($page, $locale)).($tail === '' ? '' : trim($tail, '/').'/');
    }

    /**
     * Mutlak adres (yönlendirme ve form eylemi için).
     *
     * @param  array<string, string>  $query
     */
    public function url(string $page, ?string $locale = null, string $tail = '', array $query = []): string
    {
        return rtrim(url('/'), '/').$this->path($page, $locale, $tail).($query === [] ? '' : '?'.http_build_query($query));
    }

    /**
     * E-postayla gönderilen mutlak adres: istek başlığından değil yapılandırılmış kök adresten kurulur.
     *
     * @param  array<string, string>  $query
     */
    public function mailed(string $page, ?string $locale = null, string $tail = '', array $query = []): string
    {
        return ConfiguredUrl::make(fn (): string => $this->url($page, $locale, $tail, $query));
    }

    public function routeName(string $page, string $locale): string
    {
        return "account.{$page}.{$this->locale($locale)}";
    }

    /** Desteklenen dil; verilmezse ya da tanınmazsa uygulamanın o anki dili. */
    public function locale(?string $locale = null): string
    {
        $supported = $this->policy->locales();

        foreach ([$locale, app()->getLocale()] as $candidate) {
            if (is_string($candidate) && in_array($candidate, $supported, true)) {
                return $candidate;
            }
        }

        return $this->policy->defaultLocale();
    }

    /** Dil taşımayan bir adresten (müşteri alanı) giriş ekranına gidecek ziyaretçinin dili: tarayıcı tercihi. */
    public function preferredLocale(Request $request): string
    {
        return $this->locale($request->getPreferredLanguage($this->policy->locales()));
    }

    /** @return list<string> */
    public function locales(): array
    {
        return $this->policy->locales();
    }
}
