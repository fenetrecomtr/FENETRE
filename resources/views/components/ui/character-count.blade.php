{{--
    Karakter sayaçlı çok satırlı metin: `maxlength`'li <textarea> + sınır metni. Sınır metni sunucuda basılır (JS'siz tamdır) ve
    alanın açıklamasıdır (aria-describedby); JS varken kalan karakter canlı yazılır, ekran okuyucuya yalnız yazma durunca kibarca duyurulur.
    Kullanım: <x-ui.field for="mesaj" label="Mesaj"> <x-ui.character-count id="mesaj" :max="5000" name="message" rows="6">{{ $eski }}</x-ui.character-count> </x-ui.field>
    Props: id  alan kimliği (zorunlu); max  en çok karakter (zorunlu). Diğer nitelikler <textarea>'ya geçer; slot varsayılan metindir.
--}}
@props(['id', 'max'])

<div class="ui-character-count" x-data="uiCharacterCount" data-text-remaining="{{ __('ds_primitives.characters.remaining') }}" data-text-truncated="{{ __('ds_primitives.characters.truncated') }}">
    <x-ui.textarea :id="$id" :maxlength="(int) $max" :aria-describedby="$id.'-count'" {{ $attributes }}>{{ $slot }}</x-ui.textarea>
    {{-- İki satırı da betik günceller; sunucu güncellemesi üzerine yazmaz. --}}
    <div wire:ignore>
        <p class="ui-character-count-text" id="{{ $id }}-count">{{ __('ds_primitives.characters.limit', ['max' => \Illuminate\Support\Number::format((int) $max, locale: app()->getLocale())]) }}</p>
        <p class="ui-sr-only" role="status" data-count-announcer></p>
    </div>
</div>
