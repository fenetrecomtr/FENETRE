{{--
    Sistem yüzeyi onay satırı: `x-ui.checkbox` (başlık + açıklama) bileşeninin bağımsız karşılığı; bkz. `x-sys.button`.
    Kullanım: <x-sys.choice name="subscribe[news]" label="Haberler" description="Ayda bir özet." checked />
    Props: label  başlık; description  açıklama; checked  seçili; name / value  alan adı ve değeri (varsayılan 1)
--}}
@props([
    'label',
    'description' => null,
    'checked' => false,
    'value' => '1',
])

<label class="sys-choice">
    <input type="checkbox" value="{{ $value }}" @checked($checked) {{ $attributes }}>
    <span>
        <strong>{{ $label }}</strong>
        @if (filled($description))
            <span>{{ $description }}</span>
        @endif
    </span>
</label>
