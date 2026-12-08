{{--
    Atlama bağlantısı: klavye ve ekran okuyucu kullanıcısını menüyü geçip içeriğe (ya da verilen hedefe) götürür.
    Yalnız odaklanınca görünür (taban stili base.css `.ui-skip-link`). Düzende zaten bir tane vardır; ek hedefler için kullanılır.

    Props: target hedef öğenin kimliği (varsayılan "main")
    Slot:  metin; boşsa "İçeriğe Geç"
--}}
@props(['target' => 'main'])

<a href="#{{ $target }}" {{ $attributes->merge(['class' => 'ui-skip-link chrome']) }}>
    {{ trim((string) $slot) === '' ? __('ds.skip_to_content') : $slot }}
</a>
