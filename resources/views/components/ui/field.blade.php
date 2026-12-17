{{--
    Alan: etiket + denetim + yardım metni + hata. Denetimin (input/textarea/select) id'si `for` ile aynı verilirse
    yardım ve hata metni denetime otomatik bağlanır (aria-describedby, aria-invalid).
    Kullanım: <x-ui.field for="eposta" label="E-posta" help="Size bu adresten yazarız." :error="$errors->first('eposta')" required>
                  <x-ui.input id="eposta" name="eposta" type="email" required />
              </x-ui.field>
    Grup (radyo/onay kutusu listesi): <x-ui.field fieldset for="plan" label="Plan"> ...seçenekler... </x-ui.field>
    Props: for  denetim (ya da grup) id'si; label; help; error  hata metni (boşsa gösterilmez); required / optional  etiket notu;
           `required` alanın kendi denetimine de `required` niteliği olarak iner (yıldız yalnız görseldir; input/textarea/select otomatik alır);
           helpPlacement  after (varsayılan; yardım denetimin altında) | before (biçim/koşul ipuçları: etiket ile denetim arasında);
           labelHidden  etiket görselden gizlenir, ekran okuyucuya açık kalır (ör. ipucu metni `placeholder` ile verilen sıkı formlar); etiket yine yazılır;
           orientation vertical | horizontal (geniş yerleşimde etiket solda); fieldset  true ise <fieldset> + <legend> olur.
    Hata satırı kalıcı bir canlı bölge (`aria-live="polite"`) içinde durur: Livewire canlı doğrulaması hatayı ekleyince ekran okuyucu duyurur.
    Slot: labelAction  etiket satırının sonundaki bağlantı (ör. "Parolamı Unuttum"); fieldset ile kullanılmaz.
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'for' => null,
    'label' => null,
    'help' => null,
    'error' => null,
    'required' => false,
    'optional' => false,
    'orientation' => 'vertical',
    'fieldset' => false,
    'helpPlacement' => 'after',
    'labelHidden' => false,
])

@php
    $helpId = filled($help) && $for ? \App\Support\DesignSystem\FieldAria::helpId($for) : null;
    $errorId = filled($error) && $for ? \App\Support\DesignSystem\FieldAria::errorId($for) : null;
    $tag = $fieldset ? 'fieldset' : 'div';
    $helpBefore = PrimitiveVariants::option('field.help-placement', $helpPlacement) === 'before';
    // Etiketli alanda `for` kimliğini taşıyan denetim yoksa bağ sessizce kopar: geliştirmede raporlanır.
    if (! $fieldset) {
        \App\Support\DesignSystem\FieldAria::assertControl($for, (string) $slot);
    }
@endphp

<{{ $tag }} {{ $attributes->merge([
    'class' => 'ui-field',
    'data-orientation' => PrimitiveVariants::option('field.orientation', $orientation),
    'aria-describedby' => $fieldset ? trim($helpId.' '.$errorId) ?: null : null,
]) }}>
    @if (filled($label))
        @isset($labelAction)
            <div class="ui-field-label-row">
                <x-ui.label :for="$for" :required="$required" :optional="$optional" :visually-hidden="$labelHidden">{{ $label }}</x-ui.label>
                {{ $labelAction }}
            </div>
        @else
            <x-ui.label :as="$fieldset ? 'legend' : 'label'" :for="$fieldset ? null : $for" :required="$required" :optional="$optional" :visually-hidden="$labelHidden">{{ $label }}</x-ui.label>
        @endisset
    @endif

    @if ($helpBefore && filled($help))
        <p class="ui-field-help" @if ($helpId) id="{{ $helpId }}" @endif>{{ $help }}</p>
    @endif

    {{ $slot }}

    @if (! $helpBefore && filled($help))
        <p class="ui-field-help" @if ($helpId) id="{{ $helpId }}" @endif>{{ $help }}</p>
    @endif

    <div class="ui-field-feedback" aria-live="polite">
        @if (filled($error))
            <x-ui.field-error :id="$errorId">{{ $error }}</x-ui.field-error>
        @endif
    </div>
</{{ $tag }}>
