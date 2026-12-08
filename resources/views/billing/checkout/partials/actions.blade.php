{{--
    Ödeme formunun düğmeleri: "Özeti Güncelle" ve "Ödemeye Geç". Özet kartında koşul onayından hemen sonra dururlar (DOM sırası =
    görsel sıra) ve `form` niteliğiyle ödeme formuna bağlıdır. Seçime bağlı olarak (satın alınabilirlik) `summary` ucundan yenilenir.

    Veri: $form (`CheckoutForm`), $captcha['closed'].
--}}
<div class="ui-stack" data-gap="xs">
    <x-ui.button type="submit" name="action" value="preview" form="checkout-form" variant="outline" full icon="arrow-path" formnovalidate data-checkout-manual>{{ __('site_checkout.actions.update_summary') }}</x-ui.button>
    <x-ui.button type="submit" name="action" value="place" form="checkout-form" full icon="lock-closed" data-checkout-place :disabled="! $form->canPlace() || $captcha['closed']">{{ __('site_checkout.actions.continue_payment') }}</x-ui.button>
    <x-ui.text variant="caption">{{ __('site_checkout.summary.secure_note') }}</x-ui.text>
</div>
