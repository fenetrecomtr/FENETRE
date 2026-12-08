{{-- Çıkış formu (CSRF korumalı POST). Veri: $logoutUrl, $variant (düğme görünümü). --}}
<x-ui.form layout="plain" :action="$logoutUrl" data-account-form>
    <x-ui.button type="submit" full size="sm" :variant="$variant" icon="arrow-right-start-on-rectangle">{{ __('site_customer_area.nav.logout') }}</x-ui.button>
</x-ui.form>
