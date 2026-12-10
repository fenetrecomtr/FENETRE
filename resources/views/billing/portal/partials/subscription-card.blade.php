{{--
    Abonelik kartı ve eylemleri. Onay isteyen eylem (iptal) iki biçimde sunulur:
      - JS varken `ui.alert-dialog` (`data-account-js`; JS kapalıyken gizli kalır),
      - JS'siz `<details>` yedeği (`data-account-fallback`; JS yüklenince `site-account.js` gizler).
    Veri: $subscription (`PortalSubscriptionCards` kart verisi), $customer.
--}}
@php
    $id = $subscription['id'];
    $plansId = 'plan-'.$id;
@endphp

<x-ui.card as="article" :aria-labelledby="'subscription-'.$id">
    <x-ui.card.header>
        <x-ui.card.title as="h2" :id="'subscription-'.$id">{{ $subscription['plan'] }}</x-ui.card.title>
        <x-ui.card.description>{{ $subscription['amount'] }} / {{ $subscription['period'] }}</x-ui.card.description>
        <x-slot:action>
            <x-ui.badge dot :variant="$subscription['status']['variant']">{{ $subscription['status']['label'] }}</x-ui.badge>
        </x-slot:action>
    </x-ui.card.header>

    <x-ui.card.content class="ui-stack" data-gap="sm">
        @if ($subscription['cancelling'])
            <x-ui.alert variant="warning" :title="__('site_customer_area.subscription.cancelling_title')">
                {{ __('site_customer_area.subscription.cancelling_text', ['date' => $subscription['periodEnd']]) }}
            </x-ui.alert>
        @elseif ($subscription['attention'])
            <x-ui.alert variant="warning" :title="__('site_customer_area.home.payment_attention_title')">
                {{ __('site_customer_area.home.payment_attention') }}
            </x-ui.alert>
        @endif

        @if ($subscription['upcoming'])
            <x-ui.alert variant="info">{{ __('site_customer_area.subscription.upcoming', $subscription['upcoming']) }}</x-ui.alert>
        @endif

        <x-ui.description-list variant="divided" size="sm">
            <x-ui.description-list.item :term="__('site_customer_area.subscription.current_period')">
                <time datetime="{{ $subscription['periodStartIso'] }}">{{ $subscription['periodStart'] }}</time> - <time datetime="{{ $subscription['periodEndIso'] }}">{{ $subscription['periodEnd'] }}</time>
            </x-ui.description-list.item>

            @if (! $subscription['cancelling'])
                <x-ui.description-list.item :term="__('site_customer_area.subscription.next_invoice')">
                    @if ($subscription['next'])
                        <time datetime="{{ $subscription['nextIso'] }}">{{ $subscription['next'] }}</time>
                    @else
                        -
                    @endif
                </x-ui.description-list.item>
            @endif

            @if ($subscription['trialEnds'])
                <x-ui.description-list.item :term="__('site_customer_area.subscription.trial_ends')">{{ $subscription['trialEnds'] }}</x-ui.description-list.item>
            @endif

            @if ($subscription['modules'] !== [])
                <x-ui.description-list.item :term="__('site_customer_area.subscription.modules')">
                    <x-ui.tag-list :items="$subscription['modules']" size="sm" :label="__('site_customer_area.subscription.modules')" />
                </x-ui.description-list.item>
            @endif

            <x-ui.description-list.item :term="__('site_customer_area.subscription.payment_method')">
                @if ($subscription['method'])
                    <x-ui.literal>{{ $subscription['method']['brand'] }} •••• {{ $subscription['method']['last4'] }}</x-ui.literal>
                    @if ($subscription['method']['expires'])
                        <x-ui.text as="span" tone="muted">{{ __('site_customer_area.subscription.method_expires', ['date' => $subscription['method']['expires']]) }}</x-ui.text>
                    @endif
                @else
                    <x-ui.text as="span" tone="muted">{{ __('site_customer_area.subscription.no_method') }}</x-ui.text>
                @endif
            </x-ui.description-list.item>
        </x-ui.description-list>

        {{-- Ödeme yöntemi: sağlayıcının barındırılan sayfasına gider ve geri döner. Tek düğmeli eylemlerde (bu ve aboneliği sürdürme)
             doğrulanacak alan yoktur; ret iletisi sayfa başındaki özettedir. --}}
        <x-ui.form layout="plain" :action="$areaUrls->url('payment-method')" data-account-form class="ui-actions">
            <input type="hidden" name="subscription" value="{{ $id }}">
            <x-ui.button type="submit" variant="outline" size="sm" icon="credit-card">{{ __('site_customer_area.subscription.update_method') }}</x-ui.button>
        </x-ui.form>
    </x-ui.card.content>

    @if ($subscription['plans'] !== [])
        <x-ui.card.footer>
            <x-ui.form layout="inline" :action="$areaUrls->url('plan')" data-account-form class="account-plan-form">
                <input type="hidden" name="subscription" value="{{ $id }}">
                <x-ui.field :for="$plansId" :label="__('site_customer_area.subscription.change_plan')" :help="__('site_customer_area.subscription.change_plan_hint')" :error="$errors->first('plan')">
                    <x-ui.select :id="$plansId" name="plan" :placeholder="__('site_customer_area.subscription.choose_plan')" required>
                        @foreach ($subscription['plans'] as $option)
                            <option value="{{ $option['code'] }}" @selected(old('plan') === $option['code'])>{{ $option['label'] }}</option>
                        @endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.button type="submit" size="sm" icon="arrows-right-left">{{ __('site_customer_area.subscription.change_plan_submit') }}</x-ui.button>
            </x-ui.form>
        </x-ui.card.footer>
    @endif

    <x-ui.card.footer>
        @if ($subscription['cancelling'])
            <x-ui.form layout="plain" :action="$areaUrls->url('resume')" data-account-form>
                <input type="hidden" name="subscription" value="{{ $id }}">
                <x-ui.button type="submit" size="sm" icon="arrow-uturn-left">{{ __('site_customer_area.subscription.resume') }}</x-ui.button>
            </x-ui.form>
        @else
            @php
                $cancelUrl = $areaUrls->url('cancel');
                $dialogId = 'cancel-dialog-'.$id;
                $formId = 'cancel-form-'.$id;
            @endphp

            {{-- JS yokken: <details> açılır ve iptal formunu içerir. --}}
            <x-ui.collapsible data-account-fallback>
                <x-slot:trigger>{{ __('site_customer_area.subscription.cancel') }}</x-slot:trigger>
                <x-ui.form layout="plain" :action="$cancelUrl" data-gap="sm" data-account-form class="ui-stack">
                    <input type="hidden" name="subscription" value="{{ $id }}">
                    <x-ui.text>{{ __('site_customer_area.subscription.cancel_text', ['date' => $subscription['periodEnd']]) }}</x-ui.text>
                    <x-ui.field :for="'note-'.$id" :label="__('site_customer_area.subscription.cancel_note')" optional>
                        <x-ui.textarea :id="'note-'.$id" name="note" rows="3" maxlength="500" />
                    </x-ui.field>
                    <x-ui.button type="submit" variant="destructive" size="sm">{{ __('site_customer_area.subscription.cancel_confirm') }}</x-ui.button>
                </x-ui.form>
            </x-ui.collapsible>

            {{-- JS varken: onay penceresi (alert dialog). Başlangıçta gizlidir; `site-account.js` açar. --}}
            <div hidden data-account-js>
                <x-ui.overlay-trigger :for="$dialogId" variant="outline" size="sm">
                    <x-ui.icon name="x-circle" size="sm" />
                    {{ __('site_customer_area.subscription.cancel') }}
                </x-ui.overlay-trigger>

                <x-ui.alert-dialog
                    :id="$dialogId"
                    variant="destructive"
                    :title="__('site_customer_area.subscription.cancel_dialog_title')"
                    :description="__('site_customer_area.subscription.cancel_text', ['date' => $subscription['periodEnd']])"
                    :confirm="__('site_customer_area.subscription.cancel_confirm')"
                    :cancel="__('site_customer_area.subscription.keep')"
                    :form="$formId"
                >
                    <x-ui.form layout="plain" :id="$formId" :action="$cancelUrl" data-account-form>
                        <input type="hidden" name="subscription" value="{{ $id }}">
                        <x-ui.field :for="'note-dialog-'.$id" :label="__('site_customer_area.subscription.cancel_note')" optional>
                            <x-ui.textarea :id="'note-dialog-'.$id" name="note" rows="3" maxlength="500" />
                        </x-ui.field>
                    </x-ui.form>
                </x-ui.alert-dialog>
            </div>
        @endif
    </x-ui.card.footer>
</x-ui.card>
