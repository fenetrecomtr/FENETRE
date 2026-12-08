{{--
    Radyo düğmesi. Kullanım: <x-ui.radio name="plan" value="temel" label="Temel" checked />
    Props: label; description; invalid. Aynı gruptaki radyolar aynı name'i paylaşır; grubu <x-ui.field fieldset label="..."> ile sarın.
    Etiket varsa `class` etiket satırına, yoksa radyoya uygulanır.
    Dokunma alanı: etiketliyse satırın tamamı (parmakla en az 44px), etiketsizse görünmez 44x44 (bkz. `x-ui.choice`).
    Bağlantı içeren etiket varsayılan yuvayla verilir.
--}}
@props([
    'label' => null,
    'description' => null,
    'invalid' => false,
])

<x-ui.choice type="radio" control="ui-radio" :label="$label" :description="$description" :invalid="$invalid" {{ $attributes }}>{{ $slot }}</x-ui.choice>
