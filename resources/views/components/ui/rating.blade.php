{{--
    Puanlama: 1'den `max`a kadar yerel radyo düğmeleri (JS'siz, ok tuşlarıyla), alan başlığı ve uç açıklamaları ile.
    Kullanım: <x-ui.rating id="puan" name="rating" label="Memnuniyetiniz" low="Çok kötü" high="Çok iyi" :value="$puan" required />
    Props: id  grup kimliği; name  alan adı; label  soru (zorunlu); max  en yüksek puan (varsayılan 5);
           value  seçili puan; low / high  ölçeğin uçlarının anlamı (ilk ve son seçeneğin adına da eklenir); error  hata metni; required
--}}
@props([
    'id',
    'name',
    'label',
    'max' => 5,
    'value' => null,
    'low' => null,
    'high' => null,
    'error' => null,
    'required' => false,
])

<x-ui.field fieldset :for="$id" :label="$label" :error="$error" {{ $attributes->class(['ui-rating']) }}>
    <x-ui.choice-group :id="$id" layout="row">
        @for ($score = 1; $score <= (int) $max; $score++)
            @php
                $meaning = $score === 1 ? $low : ($score === (int) $max ? $high : null);
            @endphp
            <x-ui.radio :name="$name" :value="$score" :checked="(string) $value === (string) $score" :required="$required" :invalid="filled($error)" class="ui-rating-option">{{ $score }}@if (filled($meaning))<span class="ui-sr-only">, {{ $meaning }}</span>@endif</x-ui.radio>
        @endfor
    </x-ui.choice-group>
    @if (filled($low) || filled($high))
        <div class="ui-rating-scale" aria-hidden="true">
            <span>{{ $low }}</span>
            <span>{{ $high }}</span>
        </div>
    @endif
</x-ui.field>
