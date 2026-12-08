{{--
    Ek modül seçimi (satın alınabilen ve plana dahil olmayan modüller). Plan değişince betik bu bloğu sunucudan yeniler.
    Veri: $form (`CheckoutForm`).
--}}
@if ($form->addons->isNotEmpty())
    <x-ui.field fieldset for="checkout-modules" :label="__('site_checkout.fields.modules')" optional>
        <x-ui.choice-group id="checkout-modules">
            @foreach ($form->addons as $module)
                <x-ui.checkbox
                    name="modules[]"
                    :value="$module->key"
                    :label="$module->name"
                    :description="$module->description"
                    :checked="in_array($module->key, $form->chosenKeys, true)"
                />
            @endforeach
        </x-ui.choice-group>
    </x-ui.field>
@endif
