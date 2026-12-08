{{--
    Onay kutusu. Kullanım: <x-ui.checkbox name="kvkk" value="1" label="Metni okudum" description="İsteğe bağlı açıklama" />
    Props: label  etiket (verilmezse yalnız kutu çizilir; o zaman aria-label verin); description  küçük açıklama; invalid  hata durumu;
           indeterminate  karışık durum (Alpine iyileştirmesiyle işaretlenir). checked, disabled, name, value doğrudan <input>'a geçer.
    Etiket varsa `class` etiket satırına, yoksa kutuya uygulanır.
    Dokunma alanı: etiketliyse satırın tamamı (parmakla en az 44px), etiketsizse görünmez 44x44 (bkz. `x-ui.choice`).
    Bağlantı içeren etiket varsayılan yuvayla verilir.
--}}
@props([
    'label' => null,
    'description' => null,
    'invalid' => false,
    'indeterminate' => false,
])

<x-ui.choice type="checkbox" control="ui-checkbox" :label="$label" :description="$description" :invalid="$invalid" :indeterminate="$indeterminate" {{ $attributes }}>{{ $slot }}</x-ui.choice>
