<?php

namespace App\Services\Accounts;

use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;

/**
 * Müşteri alanının adresleri: dile özel parçalar (`config/accounts.php` `slugs.area` ve `area_pages`), sitenin URL şeması
 * (`SiteUrlPolicy`) ve sonda `/` (`AccountUrls` ile aynı sözleşme). Rotalar her dil için `area.{sayfa}.{dil}` adıyla
 * kayıtlıdır; adres üretmek isteyen kod rota adını değil bu sınıfı kullanır, dil verilmezse uygulamanın o anki dili alınır
 * (müşteri alanında bu, hesabın dilidir).
 */
final class CustomerAreaUrls
{
    /**
     * Ayrı adresi olan sayfalar; `home` kök, `invoice` fatura belgesi (PDF) ucu, `support-ticket` bir talebin sayfasıdır
     * (`support`: liste, `support-new`/`support-reply`/`support-resolve`: talep işlemleri, `support-file`: ek dosyası).
     */
    public const PAGES = [
        'home', 'licenses', 'subscription', 'invoices', 'invoice', 'history', 'profile', 'plan', 'cancel', 'resume', 'payment-method', 'return', 'download',
        'support', 'support-new', 'support-ticket', 'support-reply', 'support-resolve', 'support-file',
    ];

    /** Rota adlarının ortak öneki: `area.{sayfa}.{dil}`. */
    private const ROUTE_PREFIX = 'area.';

    public function __construct(
        private readonly SiteUrlPolicy $policy,
        private readonly AccountUrls $accounts,
    ) {}

    /** Kök adres parçası: `hesabim`, `account`, `konto`... */
    public function root(string $locale): string
    {
        return $this->accounts->slug('area', $locale);
    }

    /** Kökün altındaki sayfa parçası; ana sayfa için boş. */
    public function slug(string $page, string $locale): string
    {
        return (string) config("accounts.area_pages.{$page}.{$locale}", config("accounts.area_pages.{$page}.en", ''));
    }

    /** Kök yol: `/hesabim/`, `/en/account/`. */
    public function rootPath(?string $locale = null): string
    {
        $locale = $this->accounts->locale($locale);

        return $this->policy->path($locale, $this->root($locale));
    }

    /**
     * Sayfa yolu: `/hesabim/faturalar/`, `/en/account/invoices/`. Etiket olmayan sayfalar için `$params` rota
     * parametreleridir (`invoice`, `subscription`); fatura belgesi ve imzalı indirme dosya ucu olduğu için `/` ile bitmez.
     *
     * @param  array<string, string>  $params
     */
    public function path(string $page, ?string $locale = null, array $params = []): string
    {
        $locale = $this->accounts->locale($locale);
        $root = $this->rootPath($locale);

        return match ($page) {
            'home' => $root,
            'invoice' => $root.$this->slug('invoices', $locale).'/'.($params['invoice'] ?? '').'/pdf',
            'download' => $root.$this->slug('download', $locale).'/'.($params['invoice'] ?? ''),
            'support-ticket' => $root.$this->slug('support', $locale).'/'.($params['ticket'] ?? '').'/',
            'support-reply', 'support-resolve' => $root.$this->slug('support', $locale).'/'.($params['ticket'] ?? '').'/'.$this->slug($page, $locale).'/',
            'support-new' => $root.$this->slug('support', $locale).'/'.$this->slug('support-new', $locale).'/',
            'support-file' => $root.$this->slug('support', $locale).'/'.($params['ticket'] ?? '').'/'.$this->slug('support-file', $locale).'/'.($params['media'] ?? ''),
            'plan', 'cancel', 'resume', 'payment-method' => $root.$this->slug('subscription', $locale).'/'.$this->slug($page, $locale).'/',
            'return' => $root.$this->slug('subscription', $locale).'/'.$this->slug('payment-method', $locale).'/'.$this->slug('return', $locale).'/',
            default => $root.$this->slug($page, $locale).'/',
        };
    }

    /**
     * Mutlak adres (yönlendirme, form eylemi ve bağlantı için).
     *
     * @param  array<string, string>  $params
     * @param  array<string, scalar>  $query
     */
    public function url(string $page, ?string $locale = null, array $params = [], array $query = []): string
    {
        return rtrim(url('/'), '/').$this->path($page, $locale, $params).($query === [] ? '' : '?'.http_build_query($query));
    }

    /** İmzalı belge adresi için rota adı (`URL::temporarySignedRoute`). */
    public function routeName(string $page, ?string $locale = null): string
    {
        return self::ROUTE_PREFIX.$page.'.'.$this->accounts->locale($locale);
    }

    /**
     * Rota adından müşteri alanı sayfası ve dili: `area.invoices.en` => ['invoices', 'en']; alan rotası değilse null.
     *
     * @return array{0: string, 1: string}|null
     */
    public function parse(?string $routeName): ?array
    {
        if ($routeName === null || ! str_starts_with($routeName, self::ROUTE_PREFIX)) {
            return null;
        }

        $parts = explode('.', substr($routeName, strlen(self::ROUTE_PREFIX)));
        $locale = (string) array_pop($parts);
        $page = implode('.', $parts);

        $known = in_array($page, self::PAGES, true) || in_array($page, ['profile.update', 'support-new.store'], true);

        return $known ? [$page, $locale] : null;
    }

    /**
     * İsteğin sayfasının başka dildeki karşılığı (sorgu dizesi korunur). Hesabın dili adresin dilinden farklıysa kapı bu
     * adrese yönlendirir.
     */
    public function counterpart(Request $request, Route $route, string $locale): ?string
    {
        $parsed = $this->parse($route->getName());

        if ($parsed === null) {
            return null;
        }

        [$page] = $parsed;
        $page = match ($page) {
            'profile.update' => 'profile',
            'support-new.store' => 'support-new',
            default => $page,
        };
        $params = array_map('strval', array_intersect_key($route->parameters(), array_flip(['invoice', 'ticket', 'media'])));
        $query = $request->query();

        return $this->url($page, $locale, $params, array_filter($query, is_scalar(...)));
    }
}
