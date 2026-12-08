{{-- Fiyat dipnotu: editörün blok dipnotu (varsa) ve panelden girilen/varsayılan vergi notu TEK paragraf olarak. Veri: $footnote, $note. --}}
@php
    $footnoteText = trim(implode(' ', array_filter([trim((string) ($footnote ?? '')), trim((string) ($note ?? ''))])));
@endphp

@if ($footnoteText !== '')
    <x-ui.text variant="caption">{{ $footnoteText }}</x-ui.text>
@endif
