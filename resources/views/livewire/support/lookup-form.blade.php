{{--
    "Taleplerimi bul" formu (Livewire). Adres sistemde olsa da olmasa da aynı onay metni gösterilir (adres tahmin edilemez).
    Veri: $captcha {siteKey, scriptUrl}|null, $plainStamp, $unavailable, $validHours (bağlantı ömrü, saat).
--}}
@php
    // İlk çizimde gönder düğmesi kapalıdır (betik yüklenmeden düz POST olmaz); Livewire yeniden çizimleri açık basar.
    $awaitsScript = ! \Livewire\Livewire::isLivewireRequest();
@endphp
<x-ui.card variant="outline" as="section" aria-labelledby="support-lookup-title">
    <x-ui.card.header>
        <x-ui.card.title as="h2" id="support-lookup-title">{{ __('site_support_status.support.home.lookup.title') }}</x-ui.card.title>
        <x-ui.card.description>{{ __('site_support_status.support.home.lookup.description') }}</x-ui.card.description>
    </x-ui.card.header>

    <x-ui.card.content>
        @if ($sent)
            <x-ui.alert variant="success">{{ __('site_support_status.support.home.lookup.sent', ['hours' => $validHours]) }}</x-ui.alert>
        @else
            <x-ui.form :action="route('support.portal.lookup.store')" wire:submit="submit" :data-requires-script="$plainStamp === null ? '' : null" :csrf="false">
                @if ($plainStamp === null)
                    <noscript>
                        <x-ui.alert variant="info">{{ __($unavailable ? 'support_portal.form.errors.unavailable' : 'site_support_status.support.home.lookup.noscript') }}</x-ui.alert>
                    </noscript>
                @endif

                <x-ui.error-summary :errors="$errors" :attempt="$errorAttempt" :fields="['email' => 'support-lookup-email']" />

                <x-ui.field for="support-lookup-email" :label="__('support_portal.form.fields.email')" :error="$errors->first('email')" required>
                    <x-ui.input id="support-lookup-email" type="email" name="email" :value="$awaitsScript && $email !== '' ? $email : null" wire:model="email" autocomplete="email" inputmode="email" maxlength="190" required />
                </x-ui.field>

                <x-ui.honeypot name="website" wire:model="website" :label="__('support_portal.form.fields.website')" />

                @if ($captcha)
                    <x-ui.captcha mode="explicit" :site-key="$captcha['siteKey']" :script-url="$captcha['scriptUrl']" />
                @endif

                @include('livewire.support.partials.request-error')
                @include('livewire.support.partials.script-wait')

                @if ($plainStamp !== null && $awaitsScript)
                    @include('livewire.support.partials.plain-submit', ['stamp' => $plainStamp, 'variant' => 'outline', 'icon' => 'magnifying-glass', 'label' => __('site_support_status.support.home.lookup.submit')])
                @endif

                <div class="ui-actions">
                    <x-ui.button type="submit" variant="outline" icon="magnifying-glass" loading-target="submit" :disabled="$awaitsScript" :data-awaits-script="$awaitsScript">{{ __('site_support_status.support.home.lookup.submit') }}</x-ui.button>
                </div>
            </x-ui.form>
        @endif
    </x-ui.card.content>
</x-ui.card>
