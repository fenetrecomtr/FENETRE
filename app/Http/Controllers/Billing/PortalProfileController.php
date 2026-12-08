<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Billing\Requests\PortalProfileRequest;
use App\Http\Responses\PortalPageRenderer;
use App\Services\Accounts\CustomerAreaUrls;
use App\Services\Billing\Checkout\CheckoutRejected;
use App\Services\Billing\Checkout\CountryList;
use App\Services\Billing\Portal\PortalProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Müşteri alanı profil sekmesi: arayüz dili ve fatura bilgisi (unvan, vergi no, adres); fatura bilgisi yalnız sonraki belgeleri etkiler. */
final class PortalProfileController extends BillingController
{
    public function __construct(
        private readonly PortalPageRenderer $pages,
        private readonly PortalProfileService $profiles,
        private readonly CountryList $countries,
        private readonly CustomerAreaUrls $area,
    ) {}

    public function show(Request $request): Response
    {
        return $this->pages->account($request, 'profile', 'billing.portal.profile', __('site_customer_area.profile.title'), [
            'profile' => $this->profiles->profile(CurrentCustomer::of($request)),
            'countries' => $this->countries->names(app()->getLocale()),
        ]);
    }

    public function update(PortalProfileRequest $request): RedirectResponse
    {
        $customer = CurrentCustomer::of($request);

        try {
            $this->profiles->update($customer, $request->profileData());
        } catch (CheckoutRejected $rejected) {
            return redirect()->away($this->area->url('profile'))->withInput()->withErrors([$rejected->field => $rejected->translated()]);
        }

        $language = $request->validated('language');

        if (is_string($language)) {
            $this->profiles->changeLanguage($customer, CurrentCustomer::account($request), $language);
            $this->useLocale($language);
        }

        // Dil değiştiyse adres de yeni dildeki karşılığına döner (`useLocale` uygulama dilini güncellemiştir).
        return redirect()->away($this->area->url('profile'))->with('notice', __('site_customer_area.flash.profile_saved'));
    }
}
