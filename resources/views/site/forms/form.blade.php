{{--
    İletişim / demo talebi formu (JS'siz tam çalışır). Veri: `FormPresenter::make()` çıktısı ($form).
    `novalidate`: doğrulamanın tek kaynağı sunucudur (sayfa dilinde hata özeti); `required`, tür ve klavye nitelikleri kalır.

    Belirteç: genel site çerezsiz ve sayfa önbellekli olduğundan belirteç alanı BOŞ basılır.
      - JS varken `site-forms.js` odaklanınca/gönderimde taze belirteç alır.
      - JS yokken ilk gönderim geri çevrilir ve form taze belirteçle, girilen değerler korunarak yeniden basılır
        ("tekrar gönderin" iletisi); ikinci gönderim kabul edilir (bkz. `FormFailureResponder`).
    Hatalı gönderimde değerler `value`, hatalar alan altı iletisi + `aria-invalid`/`aria-describedby` ile gelir.
    Stil ve betik bağlantıları bu şablonda değil, formu çizen çağıranda basılır (`$assets`, bkz. `App\Site\Forms\FormAssets`): sayfada bir kez.
--}}
<x-ui.form :csrf="false" :id="$form['id']" :action="$form['action']" data-site-form="" :data-token-url="$form['tokenUrl']">
    @if ($form['summary'] !== [])
        {{-- Alan hataları: her ileti alanına bağlanır, JS varken odak buraya gelir. --}}
        <x-ui.error-summary :entries="$form['summary']" :title="$form['notice']" />
    @elseif (filled($form['notice']))
        {{-- "Tekrar gönderin" ya da bot doğrulaması iletisi. Odaklanabilir: JS varken sayfa yüklenince ileti okunur. --}}
        <x-ui.alert :variant="$form['noticeVariant']" tabindex="-1" data-form-notice>{{ $form['notice'] }}</x-ui.alert>
    @endif

    {{-- Ad, e-posta, konu ve mesaj tam genişlik; kısa alanlar (telefon, şirket) yan yana. --}}
    <div class="ui-form-grid">
        @foreach ($form['fields'] as $field)
            <x-ui.field
                :for="$field['id']"
                :label="$field['label']"
                :help="$field['help']"
                :error="$field['error']"
                :required="$field['required']"
                :optional="! $field['required']"
                :data-span="in_array($field['name'], ['name', 'email', 'subject', 'message'], true) ? 'full' : null"
            >
                @if ($field['type'] === 'textarea')
                    <x-ui.character-count
                        :id="$field['id']"
                        :max="$field['max']"
                        :name="$field['name']"
                        rows="6"
                        :required="$field['required']"
                    >{{ $field['value'] }}</x-ui.character-count>
                @else
                    <x-ui.input
                        :id="$field['id']"
                        :name="$field['name']"
                        :type="$field['type']"
                        :value="$field['value']"
                        :maxlength="$field['max']"
                        :required="$field['required']"
                        :autocomplete="$field['autocomplete']"
                        :inputmode="$field['type'] === 'tel' ? 'tel' : ($field['type'] === 'email' ? 'email' : null)"
                    />
                @endif
            </x-ui.field>
        @endforeach
    </div>

    {{-- Rıza: onay kutusu zorunludur; gizlilik sayfası yayımdaysa metin ona bağlanır. --}}
    <x-ui.consent
        :id="$form['id'].'-consent'"
        name="consent"
        :checked="$form['consent']['checked']"
        :error="$form['consent']['error']"
        :error-id="$form['id'].'-consent-error'"
    >
        @if ($form['consent']['policyHref'])
            {{-- Çeviri metnine gömülen bağlantı da ortak `x-ui.link` bileşeninden basılır (güvenli adres). Etiket PHP bloğunun içinde
                 yazıldığından bu şablonun derlemesine girmez, çalışma anında ayrı çizilir. --}}
            @php
                // Bileşen çıktısının sonundaki satır sonu kırpılır: cümlede bağlantıyla noktalama arasında boşluk kalmaz.
                $policyLink = trim(\Illuminate\Support\Facades\Blade::render('<x-ui.link :href="$href">{{ $label }}</x-ui.link>', [
                    'href' => $form['consent']['policyHref'],
                    'label' => __('site_forms.consent.policy'),
                ]));
            @endphp
            {!! __('site_forms.consent.label', ['policy' => $policyLink]) !!}
        @else
            {{ __('site_forms.consent.plain') }}
        @endif
    </x-ui.consent>

    @if ($form['captcha'])
        <x-ui.captcha :site-key="$form['captcha']['siteKey']" :script-url="$form['captcha']['scriptUrl']" :noscript="__('site_forms.captcha.noscript')" />
    @endif

    <input type="hidden" name="form_token" value="{{ $form['token'] }}">
    <input type="hidden" name="return_to" value="{{ $form['returnTo'] }}">
    <input type="hidden" name="consent_version" value="{{ $form['consentVersion'] }}">

    <x-ui.honeypot :name="$form['honeypot']" :label="__('site_forms.trap')" />

    <div>
        <x-ui.button type="submit" icon="paper-airplane">{{ $form['submit'] }}</x-ui.button>
    </div>
</x-ui.form>
