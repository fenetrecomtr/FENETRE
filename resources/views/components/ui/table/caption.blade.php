{{-- Tablo başlığı (caption): tablonun erişilebilir adı. Props: srOnly (true ise yalnız ekran okuyucuya görünür). --}}
@props(['srOnly' => false])

<caption {{ $attributes->merge(['class' => $srOnly ? 'ui-sr-only' : 'ui-table-caption']) }}>{{ $slot }}</caption>
