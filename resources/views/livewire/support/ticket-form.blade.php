{{--
    Destek talebi formu (Livewire). Tek kök öğe: kart.
    Konu yazıldıkça `suggestions` dolar ("Önce bunlara bakın"); öneri yeni sekmede açılır, böylece yazılan form kaybolmaz.
    Koruma: bal tuzağı alanı, süre kontrolü ve (açıksa) Turnstile bileşeni; ekler yalnız sunucu denetiminden geçenler kabul edilir.
    JS kapalıyken aynı form düz POST ile gönderilir (`partials/plain-submit`; Livewire düğmesi stille gizlenir). Bot doğrulaması açıksa (ya da eksik
    yapılandırılmışsa) betiksiz yol yoktur: `data-requires-script` alanları gizler, `<noscript>` uyarısı nedeni ve e-posta yolunu gösterir.
    Hatalı gönderimde formun başındaki hata özeti her iletiyi alanına bağlar ve odağı alır (`$errorAttempt`).
    Veri: $types (TicketType listesi), $maxAttachments, $attachmentRows, $bodyMax, $captcha {siteKey, scriptUrl}|null,
          $plainStamp (betiksiz yol damgası ya da null), $unavailable, $contactEmail.
--}}
@php
    // İlk çizimde gönder düğmesi kapalıdır (betik yüklenmeden düz POST olmaz); Livewire yeniden çizimleri açık basar.
    $awaitsScript = ! \Livewire\Livewire::isLivewireRequest();
@endphp
<x-ui.card as="section" aria-labelledby="support-form-title">
    <x-ui.card.header>
        <x-ui.card.title as="h2" id="support-form-title">{{ __('site_support_status.support.home.form.title') }}</x-ui.card.title>
        <x-ui.card.description>{{ __('site_support_status.support.home.form.description') }}</x-ui.card.description>
    </x-ui.card.header>

    <x-ui.card.content>
        <x-ui.form :action="route('support.portal.tickets.store')" wire:submit="submit" enctype="multipart/form-data" :data-requires-script="$plainStamp === null ? '' : null" :csrf="false">
            @if ($plainStamp === null)
                <noscript>
                    <x-ui.alert variant="info">
                        {{ __($unavailable ? 'support_portal.form.errors.unavailable' : 'site_support_status.support.home.form.noscript') }}
                        @if ($contactEmail !== '')
                            <x-ui.link :href="'mailto:'.$contactEmail">{{ $contactEmail }}</x-ui.link>
                        @endif
                    </x-ui.alert>
                </noscript>
            @endif

            <x-ui.error-summary
                :errors="$errors"
                :attempt="$errorAttempt"
                :fields="[
                    'name' => 'support-name', 'email' => 'support-email', 'type' => 'support-type', 'subject' => 'support-subject',
                    'body' => 'support-body', 'domain' => 'support-domain', 'licenseKey' => 'support-license',
                    'attachments' => 'support-attachments', 'consent' => 'support-consent',
                ]"
            />

            <div class="ui-form-grid">
                <x-ui.field for="support-name" :label="__('support_portal.form.fields.name')" :error="$errors->first('name')" required>
                    <x-ui.input id="support-name" type="text" name="name" :value="$awaitsScript && $name !== '' ? $name : null" wire:model="name" autocomplete="name" maxlength="150" required />
                </x-ui.field>

                <x-ui.field for="support-email" :label="__('support_portal.form.fields.email')" :error="$errors->first('email')" required>
                    <x-ui.input id="support-email" type="email" name="email" :value="$awaitsScript && $email !== '' ? $email : null" wire:model="email" autocomplete="email" inputmode="email" maxlength="190" required />
                </x-ui.field>
            </div>

            <x-ui.field for="support-type" :label="__('support_portal.form.fields.type')" :error="$errors->first('type')" required>
                <x-ui.select id="support-type" name="type" wire:model="type" required>
                    @foreach ($types as $case)
                        <option value="{{ $case->value }}" @selected($type === $case->value)>{{ $case->getLabel() }}</option>
                    @endforeach
                </x-ui.select>
            </x-ui.field>

            <x-ui.field for="support-subject" :label="__('support_portal.form.fields.subject')" :help="__('site_support_status.support.home.form.help.subject')" :error="$errors->first('subject')" required>
                <x-ui.input id="support-subject" type="text" name="subject" :value="$awaitsScript && $subject !== '' ? $subject : null" wire:model.live.debounce.500ms="subject" maxlength="190" enterkeyhint="next" autocomplete="off" required />
            </x-ui.field>

            @if ($suggestions !== [])
                <x-ui.callout variant="info" icon="light-bulb" :title="__('site_support_status.support.home.suggestions.title')" aria-live="polite">
                    <div class="ui-stack" data-gap="sm">
                        <x-ui.text variant="small" tone="muted">{{ __('site_support_status.support.home.suggestions.description') }}</x-ui.text>

                        <ul class="ui-stack" data-gap="xs">
                            @foreach ($suggestions as $suggestion)
                                <x-ui.card as="li" variant="outline" size="sm" wire:key="suggestion-{{ $suggestion['id'] }}">
                                    <x-ui.card.content class="support-suggestion-row">
                                        <div class="ui-stack" data-gap="xs">
                                            <x-ui.link :href="$suggestion['url']" external wire:click="articleOpened({{ $suggestion['id'] }})">{{ $suggestion['title'] }}</x-ui.link>
                                            @if (filled($suggestion['excerpt']))
                                                <x-ui.text variant="small" tone="muted">{{ $suggestion['excerpt'] }}</x-ui.text>
                                            @endif
                                        </div>
                                        <x-ui.button type="button" variant="ghost" size="sm" icon="hand-thumb-down" wire:click="articleDismissed({{ $suggestion['id'] }})">{{ __('site_support_status.support.home.suggestions.dismiss') }}</x-ui.button>
                                    </x-ui.card.content>
                                </x-ui.card>
                            @endforeach
                        </ul>
                    </div>
                </x-ui.callout>
            @endif

            <x-ui.field for="support-body" :label="__('support_portal.form.fields.body')" :help="__('site_support_status.support.home.form.help.body')" :error="$errors->first('body')" required>
                <x-ui.character-count id="support-body" :max="$bodyMax" name="body" wire:model="body" rows="6" required>{{ $awaitsScript ? $body : '' }}</x-ui.character-count>
            </x-ui.field>

            <x-ui.card variant="outline" size="sm" as="section" aria-labelledby="support-optional-title">
                <x-ui.card.header>
                    <x-ui.card.title as="h3" id="support-optional-title">{{ __('site_support_status.support.home.form.optional') }}</x-ui.card.title>
                </x-ui.card.header>

                <x-ui.card.content class="ui-stack">
                    <div class="ui-form-grid">
                        <x-ui.field for="support-domain" :label="__('support_portal.form.fields.domain')" :help="__('site_support_status.support.home.form.help.domain')" :error="$errors->first('domain')" optional>
                            <x-ui.input id="support-domain" type="text" name="domain" :value="$awaitsScript && $domain !== '' ? $domain : null" wire:model="domain" inputmode="url" autocapitalize="none" autocomplete="off" maxlength="253" />
                        </x-ui.field>

                        <x-ui.field for="support-license" :label="__('support_portal.form.fields.licenseKey')" :help="__('site_support_status.support.home.form.help.license_key')" :error="$errors->first('licenseKey')" optional>
                            <x-ui.input id="support-license" type="text" name="licenseKey" :value="$awaitsScript && $licenseKey !== '' ? $licenseKey : null" wire:model="licenseKey" autocapitalize="none" autocomplete="off" spellcheck="false" maxlength="128" />
                        </x-ui.field>
                    </div>

                    <x-ui.field for="support-attachments" :label="__('support_portal.form.fields.attachments')" :help="__('site_support_status.support.home.form.help.attachments', ['count' => $maxAttachments])" :error="$errors->first('attachments') ?: $errors->first('attachments.*')" optional>
                        <x-ui.file-upload id="support-attachments" name="attachments[]" wire:model="attachments" multiple>
                            @include('livewire.support.partials.attachments')
                        </x-ui.file-upload>
                    </x-ui.field>
                </x-ui.card.content>
            </x-ui.card>

            <x-ui.honeypot name="website" wire:model="website" :label="__('support_portal.form.fields.website')" />

            <x-ui.consent name="consent" :checked="$awaitsScript && $consent" wire:model="consent" id="support-consent" :error="$errors->first('consent')" error-id="support-consent-error">
                {{ __('site_support_status.support.home.form.consent') }}
            </x-ui.consent>

            @if ($captcha)
                <x-ui.captcha mode="explicit" :site-key="$captcha['siteKey']" :script-url="$captcha['scriptUrl']" />
            @endif

            @include('livewire.support.partials.request-error')
            @include('livewire.support.partials.script-wait', ['contactEmail' => $contactEmail])

            @if ($plainStamp !== null && $awaitsScript)
                @include('livewire.support.partials.plain-submit', ['stamp' => $plainStamp, 'icon' => 'paper-airplane', 'label' => __('site_support_status.support.home.form.submit')])
            @endif

            <div class="ui-actions">
                <x-ui.button type="submit" icon="paper-airplane" loading-target="submit, attachments" :disabled="$awaitsScript" :data-awaits-script="$awaitsScript">{{ __('site_support_status.support.home.form.submit') }}</x-ui.button>
            </div>
        </x-ui.form>
    </x-ui.card.content>
</x-ui.card>
