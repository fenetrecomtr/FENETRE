{{--
    Yazışma: zaman sırasıyla iletiler (sıralı liste). Alt bileşen: message-thread.item.
    Kullanım: <x-ui.message-thread label="Yazışma"> <x-ui.message-thread.item author="Ada" body="Merhaba" /> </x-ui.message-thread>
    Props: label  listenin erişilebilir adı (yanında görünür başlık yoksa verin)
           live   true ise eklenen yeni iletiler ekran okuyucuya duyurulur (`aria-live="polite"`, yalnız eklemeler; canlı yazışma için)
--}}
@props(['label' => null, 'live' => false])

<ol {{ $attributes->merge(['class' => 'ui-thread', 'aria-label' => $label, 'aria-live' => $live ? 'polite' : null, 'aria-relevant' => $live ? 'additions' : null]) }}>{{ $slot }}</ol>
