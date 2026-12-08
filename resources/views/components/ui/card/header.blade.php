{{-- Kart üst alanı: başlık + açıklama; sağ üst eylem için `action` slotu. --}}
<div {{ $attributes->merge(['class' => 'ui-card-header']) }}>
    <div class="ui-card-heading">{{ $slot }}</div>
    @isset($action)
        <div class="ui-card-action">{{ $action }}</div>
    @endisset
</div>
