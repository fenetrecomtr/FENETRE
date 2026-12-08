{{--
    CTA şeridi: tam genişlikte ince, tek satırlık çağrı; yanında satır içi form ya da eylem düğmeleri.
    Form verilirse standart bir POST/GET formudur (JS'siz çalışır); POST'ta CSRF jetonu otomatik eklenir.

    Kullanım:  <x-ui.section.cta-band :title="..." :form="['action' => route(...), 'label' => '...', 'submit' => '...']" />
               <x-ui.section.cta-band :title="..." :actions="[['label' => '...', 'href' => '...']]" />
    Props:     title        Çağrı metni (zorunlu)
               description  Kısa destek metni
               actions      Eylem listesi (bkz. shared/b-actions); `form` verilmezse kullanılır
               form         Satır içi form: action (zorunlu), submit (düğme metni, zorunlu), label (alan etiketi, ekran okuyucu için),
                            method (post|get; varsayılan post), name (varsayılan email), type (varsayılan email), placeholder,
                            autocomplete / inputmode (verilmezse türden türetilir), hidden (ek gizli alanlar: ad => değer),
                            value (alanın ilk değeri; sunucu doğrulaması sonrası `old()` değeri), error (hata iletisi: alan geçersiz işaretlenir ve ileti okuyucuya duyurulur),
                            status (başarı/durum iletisi; `role=status` ile duyurulur), consent (verilirse zorunlu onay kutusunun metni; ad `consent`, değer 1),
                            honeypot (verilirse bot tuzağı alanının adı; etiketi dilden gelir). `action` ya da `submit` boşsa form basılmaz, `actions` kullanılır.
               note         Form altı küçük not (gizlilik vb.)
               variant      band (varsayılan; ince tek satırlık şerit) | footer (sayfa sonu kapanış çağrısı: büyük başlık, ortalı, geniş dikey boşluk)
               tone         brand (varsayılan; yumuşak vurgu zeminli açık şerit) | muted (nötr şerit)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Slotlar:   Varsayılan slot, form/eylem yerine özel içerik koymak için kullanılabilir.
--}}
@use('App\Support\DesignSystem\SectionVariants')
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'description' => null,
    'actions' => [],
    'form' => null,
    'note' => null,
    'variant' => 'band',
    'tone' => 'brand',
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $tone = SectionVariants::option('cta-band.tone', $tone);
    $variant = SectionVariants::option('cta-band.variant', $variant);
    // Eylem adresi ya da düğme metni eksik form basılmaz; yerine eylem listesi (varsa) çizilir.
    $form = is_array($form) && filled($form['action'] ?? null) && filled($form['submit'] ?? null) ? $form : null;
    $actions = SectionItems::keep($actions, ['label', 'href']);
    $uid = SectionIds::make($title, $id);
    $errorId = $uid.'-error';
    $method = strtolower($form['method'] ?? 'post') === 'get' ? 'get' : 'post';
    // Alan türüne uygun otomatik doldurma ve mobil klavye ipuçları (e-posta dışındaki türlerde e-posta önerilmez).
    $fieldType = $form['type'] ?? 'email';
    $autocomplete = $form['autocomplete'] ?? match ($fieldType) {
        'email' => 'email',
        'tel' => 'tel',
        'url' => 'url',
        default => 'off',
    };
    $inputMode = $form['inputmode'] ?? match ($fieldType) {
        'email' => 'email',
        'tel' => 'tel',
        'url' => 'url',
        default => null,
    };
@endphp

<section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-cta-band']) }} data-section="cta-band" data-tone="{{ $tone }}" data-variant="{{ $variant }}" aria-labelledby="{{ $uid }}-title">
    <div class="ui-container ui-cta-band-row">
        <div class="ui-cta-band-copy">
            <x-ui.heading :level="SectionHeading::level($tag)" :size="$variant === 'footer' ? 'xl' : 'base'" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
            @if ($description)
                <p class="ui-cta-band-text">{{ $description }}</p>
            @endif
        </div>

        <div class="ui-cta-band-action">
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @elseif ($form)
                <form class="ui-cta-band-form" action="{{ \App\Support\DesignSystem\SafeHref::clean($form['action']) }}" method="{{ $method }}">
                    @if ($method === 'post')
                        @csrf
                    @endif
                    @foreach ($form['hidden'] ?? [] as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach

                    @if (filled($form['status'] ?? null))
                        <p class="ui-cta-band-status" role="status"><x-ui.icon name="check-circle" size="sm" />{{ $form['status'] }}</p>
                    @endif

                    <label class="ui-sr-only" for="{{ $uid }}-field">{{ $form['label'] ?? __('ds_sections_b.cta_email_label') }}</label>
                    <x-ui.input
                        :id="$uid.'-field'"
                        size="lg"
                        :type="$fieldType"
                        :name="$form['name'] ?? 'email'"
                        :autocomplete="$autocomplete"
                        :inputmode="$inputMode"
                        enterkeyhint="send"
                        :placeholder="$form['placeholder'] ?? null"
                        :value="$form['value'] ?? null"
                        :invalid="filled($form['error'] ?? null)"
                        :aria-describedby="filled($form['error'] ?? null) ? $errorId : null"
                        required
                    />
                    <x-ui.button type="submit" size="lg">{{ $form['submit'] }}</x-ui.button>

                    @if (filled($form['error'] ?? null))
                        <x-ui.field-error :id="$errorId" class="ui-cta-band-error">{{ $form['error'] }}</x-ui.field-error>
                    @endif

                    @if (filled($form['consent'] ?? null))
                        <x-ui.checkbox name="consent" value="1" :label="$form['consent']" class="ui-cta-band-consent" required />
                    @endif

                    @if (filled($form['honeypot'] ?? null))
                        <x-ui.honeypot :name="$form['honeypot']" :label="__('ds_sections_b.cta_honeypot')" />
                    @endif
                </form>
                @if ($note)
                    <p class="ui-cta-band-note">{{ $note }}</p>
                @endif
            @else
                <x-ui.section.shared.b-actions :actions="$actions" />
            @endif
        </div>
    </div>
</section>
