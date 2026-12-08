{{--
    Dosya yükleme: temel her zaman yerel <input type="file">'dır (JS'siz çalışır). JS ile dile uygun tetikleyici düğme (tarayıcı
    dilindeki "Dosya Seç" yerine), sürükle-bırak alanı, ilerleme çubuğu ve canlı durum metni gelir. Livewire yükleme olaylarını dinler.
    Kullanım: <x-ui.field for="ekler" label="Ekler" :error="$error">
                  <x-ui.file-upload id="ekler" wire:model="attachments" multiple>
                      <ul class="ui-attachments"> <x-ui.attachment ... /> </ul>
                  </x-ui.file-upload>
              </x-ui.field>
    Props: id  girdi kimliği (zorunlu). Diğer nitelikler (name, wire:model, multiple, accept, disabled) girdiye geçer.
    Slot:  seçilen/yüklenen dosyaların listesi (`x-ui.attachment`).
    Gönderim düğmesi yükleme sürerken `x-ui.button loading-target="submit, <özellik>"` ile kapatılır.
--}}
@props(['id'])

<div
    class="ui-file-upload"
    x-data="uiFileUpload"
    wire:ignore.self
    data-text-uploading="{{ __('ds_primitives.upload.uploading') }}"
    data-text-done="{{ __('ds_primitives.upload.done') }}"
    data-text-failed="{{ __('ds_primitives.upload.failed') }}"
    data-text-rejected="{{ __('ds_primitives.upload.rejected') }}"
>
    <div class="ui-file-upload-zone">
        <x-ui.input type="file" :id="$id" {{ $attributes->class(['ui-file-upload-input']) }} />
        <label for="{{ $id }}" class="ui-button chrome press ui-file-upload-trigger" data-variant="outline" data-size="sm">
            <x-ui.icon name="arrow-up-tray" size="sm" />
            {{ $attributes->has('multiple') ? __('ds_primitives.upload.choose_many') : __('ds_primitives.upload.choose') }}
        </label>
        <span class="ui-file-upload-hint">{{ __('ds_primitives.upload.drop') }}</span>
    </div>

    {{-- İlerleme ve durum metnini betik yazar; sunucu güncellemesi üzerine yazmaz. --}}
    <div class="ui-file-upload-feedback" wire:ignore>
        <progress class="ui-file-upload-progress" max="100" value="0" aria-label="{{ __('ds_primitives.upload.progress') }}" hidden></progress>
        <p class="ui-file-upload-status" role="status"></p>
    </div>

    {{ $slot }}
</div>
