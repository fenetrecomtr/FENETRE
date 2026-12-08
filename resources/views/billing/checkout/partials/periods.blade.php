{{--
    Faturalama dönemi: yalnız seçili plan ve para biriminde fiyatı olan dönemler. Plan ya da para birimi değişince betik bu bloğu yeniler.
    Veri: $form (`CheckoutForm`), $errors.
--}}
<x-ui.field fieldset for="checkout-period" :label="__('billing_checkout.fields.period')" :error="$errors->first('period')" required>
    <x-ui.choice-group id="checkout-period" layout="row">
        @foreach ($form->periods as $period)
            <x-ui.radio name="period" :value="$period->value" :label="$period->getLabel()" :checked="$period === $form->period" required />
        @endforeach
    </x-ui.choice-group>
</x-ui.field>
