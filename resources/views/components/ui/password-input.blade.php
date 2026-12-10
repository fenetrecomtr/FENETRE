{{--
    Parola girdisi: göster/gizle düğmesi ve büyük harf kilidi uyarısı. İkisi de iyileştirmedir (`uiPassword`); betiksiz
    sayfada yalın bir parola alanıdır. `<x-ui.field for="...">` içinde yardım/hata metni girdiye kendiliğinden bağlanır.
    Kullanım: <x-ui.password-input id="password" name="password" autocomplete="current-password" required />
    Props: id    girdi kimliği (zorunlu; düğme `aria-controls` ile ona bağlanır)
    Diğer nitelikler (name, autocomplete, required, minlength ...) doğrudan <input>'a geçer.
--}}
@props(['id'])

<div class="ui-password" x-data="uiPassword">
    <x-ui.input-group>
        <x-ui.input :id="$id" type="password" x-ref="input" autocapitalize="none" spellcheck="false" {{ $attributes }} />
        <x-slot:suffix>
            <x-ui.button variant="ghost" size="icon-sm" :label="__('ds_primitives.password.show')" :aria-controls="$id" aria-pressed="false" x-ref="toggle" hidden class="ui-password-toggle">
                <x-ui.icon name="eye" size="sm" class="ui-password-show" />
                <x-ui.icon name="eye-slash" size="sm" class="ui-password-hide" />
            </x-ui.button>
        </x-slot:suffix>
    </x-ui.input-group>
    <p class="ui-field-help ui-password-caps" role="status" x-ref="caps" data-message="{{ __('ds_primitives.password.caps_lock') }}"></p>
</div>
