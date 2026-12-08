{{--
    Avatar grubu: avatarlar üst üste biner; fazlası "+N" ile gösterilir.
    Kullanım: <x-ui.avatar-group :more="3"> <x-ui.avatar name="Ada" /> <x-ui.avatar name="Can" /> </x-ui.avatar-group>
    Props: more  gösterilmeyen kişi sayısı (0 ise "+N" avatarı çizilmez); size  "+N" avatarının boyutu (içindeki avatarlarla aynı olmalı).
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'more' => 0,
    'size' => 'md',
])

<div {{ $attributes->merge(['class' => 'ui-avatar-group', 'role' => 'group']) }}>
    {{ $slot }}
    @if ((int) $more > 0)
        <span class="ui-avatar" data-size="{{ PrimitiveVariants::for('avatar-group')->size($size) }}" role="img" aria-label="{{ __('ds_primitives.avatar_more', ['count' => (int) $more]) }}">
            <span aria-hidden="true">+{{ (int) $more }}</span>
        </span>
    @endif
</div>
