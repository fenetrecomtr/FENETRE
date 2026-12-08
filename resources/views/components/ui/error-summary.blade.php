{{--
    Hata özeti: hatalı gönderimden sonra formun başında, her hatayı ilgili alana bağlayan liste.
    Kullanım: <x-ui.error-summary :errors="$errors" :fields="['name' => 'ad', 'email' => 'eposta']" />
    Livewire: <x-ui.error-summary :errors="$errors" :fields="[...]" :attempt="$errorAttempt" />
    Props: errors  hata torbası (MessageBag ya da ViewErrorBag); fields  hata anahtarı => alan kimliği (sayfa sırasıyla);
           entries  hazır satırlar [{id, message}] (torba yoksa); title  başlık (verilmezse ortak metin);
           attempt  Livewire formunda başarısız gönderim sayacı. Verilirse özet her çizimde DOM'da durur (hata yokken gizli) ve odak
           yalnız sayaç artınca taşınır: canlı doğrulama odağı çalmaz. Verilmezse (sunucu çizimi) odak sayfa yüklenince taşınır.
    Rol: `role="group"` + ad (canlı bölge DEĞİL); odak özete taşındığı için okunur (GOV.UK/WCAG 3.3.1: çift duyuru yok).
    JS'siz: bağlantılar sayfa içi çapadır, liste eksiksizdir. JS ile (`uiErrorSummary`) odak özete gelir, bağlantı alanı odaklar ve
    Livewire sayfasında belge başlığına "Hata:" ön eki eklenir (sunucu çiziminde ön eki sunucu basar).
--}}
@use('App\Support\DesignSystem\ErrorSummary')

@props([
    'errors' => null,
    'fields' => [],
    'entries' => null,
    'title' => null,
    'attempt' => null,
])

@php
    $rows = $entries ?? ErrorSummary::entries($errors, $fields);
    $live = $attempt !== null;
@endphp

@if ($rows !== [] || $live)
    <x-ui.alert
        variant="destructive"
        :title="$title ?? __('ds_primitives.error_summary_title')"
        live="off"
        {{ $attributes->class(['ui-error-summary'])->merge([
            'role' => 'group',
            'aria-label' => $title ?? __('ds_primitives.error_summary_title'),
            'tabindex' => '-1',
            'x-data' => 'uiErrorSummary',
            'data-error-attempt' => $live ? (string) $attempt : null,
            'data-title-prefix' => $live ? __('ds_primitives.error_prefix') : null,
            'hidden' => $rows === [] ? true : null,
        ]) }}
    >
        <ul class="ui-error-summary-list">
            @foreach ($rows as $row)
                <li>
                    @if ($row['id'])
                        <x-ui.link :href="'#'.$row['id']">{{ $row['message'] }}</x-ui.link>
                    @else
                        {{ $row['message'] }}
                    @endif
                </li>
            @endforeach
        </ul>
    </x-ui.alert>
@endif
