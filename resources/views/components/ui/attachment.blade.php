{{--
    Ek satırı: dosya adı (adres verilirse indirme bağlantısı), boyut, durum ve isteğe bağlı kaldırma düğmesi.
    `<ul class="ui-attachments">` içinde kullanılır (ya da `x-ui.message-thread.item` `attachments` yuvasında).
    Boyut çağıran tarafından yerel biçimlenir: `Number::fileSize($bytes, locale: app()->getLocale())`.
    Kullanım: <x-ui.attachment name="rapor.pdf" size="120 KB" removable wire:click="removeAttachment(0)" wire:key="ek-0" />
    Props: name  dosya adı (zorunlu); size  biçimlenmiş boyut; status ready | uploading | stored | error (durum metinle de yazılır);
           progress  yükleme yüzdesi (0-100; yalnız `status=uploading`: ilerleme çubuğu çizilir ve durum `role="status"` bölgesindedir);
           message  hata/açıklama satırı; href  indirme adresi; removable  kaldırma düğmesi (`wire:click` düğmeye geçer);
           removeLabel  kaldırma düğmesinin erişilebilir adı (varsayılan "Kaldır: dosya adı"; aynı adlı dosyalar varsa ayırt edici verin)
--}}
@use('App\Support\DesignSystem\PrimitiveVariants')

@props([
    'name',
    'size' => null,
    'status' => 'ready',
    'message' => null,
    'href' => null,
    'removable' => false,
    'removeLabel' => null,
    'progress' => null,
])

@php
    $status = PrimitiveVariants::for('attachment')->variant($status);
    $state = PrimitiveVariants::hasAttachmentStateText($status) ? __('ds_primitives.attachment_status.'.$status) : null;
@endphp

<li {{ $attributes->whereDoesntStartWith('wire:click')->merge(['class' => 'ui-attachment', 'data-status' => $status]) }}>
    <x-ui.icon name="paper-clip" size="sm" class="ui-attachment-icon" />
    <div class="ui-attachment-body">
        <div class="ui-attachment-line">
            @if (filled($href))
                <x-ui.link :href="$href" class="ui-attachment-name" download>{{ $name }}</x-ui.link>
            @else
                <span class="ui-attachment-name">{{ $name }}</span>
            @endif
            @if (filled($size))
                <span class="ui-attachment-meta">{{ $size }}</span>
            @endif
            @if ($state)
                <span class="ui-attachment-meta" role="status">{{ $state }}</span>
            @endif
        </div>
        @if ($status === 'uploading' && $progress !== null)
            <x-ui.progress size="sm" :value="max(0, min(100, (int) $progress))" :label="$name" />
        @endif
        @if (filled($message))
            <x-ui.field-error>{{ $message }}</x-ui.field-error>
        @endif
    </div>
    @if ($removable)
        <x-ui.button variant="ghost" size="icon-sm" icon="x-mark" :label="$removeLabel ?? __('ds_primitives.attachment_remove', ['name' => $name])" {{ $attributes->whereStartsWith('wire:click') }} />
    @endif
</li>
