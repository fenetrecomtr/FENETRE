{{--
    Klavye kısayolları: tarayıcı betiğinin okuduğu JSON tanımı ve "?" ile açılan yardım penceresi.
    Veri kaynağı App\Support\Shortcuts\ShortcutRegistry; davranış resources/js/panel/shortcuts.js.
--}}
<script type="application/json" id="panel-shortcuts-data">@json($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE)</script>

@include('filament.shortcuts.help')
