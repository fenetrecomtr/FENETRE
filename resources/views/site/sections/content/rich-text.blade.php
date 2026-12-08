{{--
    Zengin metin bölümü (`rich_text`): `ui.prose` + (uzun metinde) içindekiler.
    Değişkenler: $html (süzülmüş, başlıklara kimlik eklenmiş HTML), $toc (içindekiler maddeleri; boşsa gösterilmez),
                 $embedded (true: sayfa şablonu kabı ve içindekileri kurar; bölüm yalnız metni basar).
--}}
@if ($embedded)
    <x-ui.prose class="ui-section-rich-text" data-embedded="true">{!! $html !!}</x-ui.prose>
@else
    <div class="ui-container ui-section-rich-text">
        @if (count($toc) > 0)
            <x-ui.table-of-contents :items="$toc" collapsible class="ui-section-rich-text-toc" />
        @endif

        <x-ui.prose measure>{!! $html !!}</x-ui.prose>
    </div>
@endif
