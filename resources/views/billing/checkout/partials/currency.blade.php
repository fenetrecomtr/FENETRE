{{--
    Para birimi seçimi: yalnız seçili planın fiyatı olan ve ödeme sürücüsü bulunan birimler. Plan değişince betik bu bloğu yeniler.
    Veri: $form (`CheckoutForm`), $errors.
--}}
<x-ui.field for="checkout-currency" :label="__('billing_checkout.fields.currency')" :error="$errors->first('currency')" required>
    <x-ui.select id="checkout-currency" name="currency" required>
        @foreach ($form->currencies as $code)
            <option value="{{ $code }}" @selected($code === $form->currency)>{{ \App\Enums\Currency::from($code)->getLabel() }}</option>
        @endforeach
    </x-ui.select>
</x-ui.field>
