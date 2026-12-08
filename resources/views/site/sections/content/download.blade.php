{{--
    İndirme bölümü (`download`): dosya kartı. Dosya özgün adıyla ve aynı kaynaktan sunulur; bağlantı `download`
    özniteliği taşır, güvenli `rel` ve ekran okuyucu için dosya adını içerir.
    Değişkenler: $file (url, file_name, type, size, mime, icon), $href, $title, $description, $label.
--}}
<div class="ui-container ui-section-download">
    <x-ui.card as="article" variant="outline" class="ui-section-download-card">
        <span class="ui-section-download-icon" aria-hidden="true">
            <x-ui.icon :name="$file['icon']" size="lg" />
        </span>

        <div class="ui-section-download-body">
            <x-ui.heading level="2" size="lg">{{ $title }}</x-ui.heading>
            @if ($description !== '')
                <p class="ui-section-download-text">{{ $description }}</p>
            @endif
            <p class="ui-section-download-meta">
                <span>{{ $file['type'] }}</span>
                @if ($file['size'] !== '')
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ $file['size'] }}</span>
                @endif
            </p>
        </div>

        <x-ui.button :href="$href" icon="arrow-down-tray" :download="$file['file_name']" rel="noopener noreferrer" class="ui-section-download-action">
            {{ $label }}<span class="ui-sr-only"> {{ $title }}</span>
        </x-ui.button>
    </x-ui.card>
</div>
