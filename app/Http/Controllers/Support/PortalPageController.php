<?php

namespace App\Http\Controllers\Support;

use App\Models\Support\Ticket;
use App\Services\Support\Portal\Data\PortalPage;
use App\Services\Support\Portal\PortalPageRenderer;
use App\Settings\MonitoringSettings;
use App\Support\Site\BrandContact;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Destek portalının oturumsuz giriş sayfaları: ana sayfa (talep formu, talep sorgulama) ve "talebiniz alındı" sayfası.
 * Formların kendisi Livewire bileşenleridir (`TicketForm`, `LookupForm`; betiksiz POST: `PortalFormController`); bu sınıf yalnız
 * sayfayı ve ortak verisini kurar.
 */
final class PortalPageController
{
    /** Talep kimliği (ULID) biçimi: biçimi tutmayan değer veritabanına sorulmaz. */
    private const REFERENCE = '/^[0-9A-HJKMNP-TV-Z]{26}$/i';

    public function __construct(
        private readonly PortalPageRenderer $pages,
        private readonly BrandContact $brand,
        private readonly MonitoringSettings $monitoring,
    ) {}

    public function home(Request $request): Response
    {
        return $this->pages->render($request, new PortalPage(
            view: 'support.pages.home',
            title: __('site_support_status.support.home.title'),
            description: __('site_support_status.support.home.description'),
            data: [
                'statusUrl' => $this->statusUrl(),
                'contact' => $this->contact(),
            ],
            breadcrumbs: [$this->homeCrumb()],
        ));
    }

    /**
     * "Talebiniz alındı": adres kişisel veri taşımaz. `ref` geçerli bir talebe aitse yalnız talep numarası gösterilir;
     * geçersizse sayfa numarasız aynı yanıtı verir (talep varlığı sezdirilmez).
     */
    public function received(Request $request): Response
    {
        $reference = (string) $request->query('ref', '');
        $ticket = preg_match(self::REFERENCE, $reference) === 1
            ? Ticket::query()->notSpam()->where('public_id', $reference)->first()
            : null;

        return $this->pages->render($request, new PortalPage(
            view: 'support.pages.received',
            title: __('site_support_status.support.received.title'),
            description: __('site_support_status.support.received.description'),
            data: [
                'number' => $ticket?->ticket_no,
                'rejected' => array_values((array) $request->session()->get('support_rejected_attachments', [])),
            ],
            breadcrumbs: [$this->homeCrumb(), ['name' => __('site_support_status.support.received.title'), 'url' => route('support.portal.received')]],
        ));
    }

    /** Durum sayfası ayardan açıksa adresi; kapalıysa null (kapalı sayfaya bağlantı verilmez). */
    private function statusUrl(): ?string
    {
        return $this->monitoring->enabled && $this->monitoring->public_status_enabled
            ? route('status.show', ['lang' => app()->getLocale()])
            : null;
    }

    /**
     * Genel ayarlardaki doğrudan iletişim yolları (sitenin diğer yüzeyleriyle aynı doğrulama ve okunur telefon biçimi);
     * boş ya da geçersiz olan verilmez.
     *
     * @return array{email: string|null, phone: string|null, phoneHref: string|null}
     */
    private function contact(): array
    {
        ['email' => $email, 'phone' => $phone] = $this->brand->channels();

        return [
            'email' => $email['address'] ?? null,
            'phone' => $phone['display'] ?? null,
            'phoneHref' => $phone['href'] ?? null,
        ];
    }

    /** @return array{name: string, url: string} */
    private function homeCrumb(): array
    {
        return ['name' => __('site_support_status.support.home.title'), 'url' => route('support.portal.home')];
    }
}
