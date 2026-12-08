{{--
    Tablo bölümü (`table`): `ui.table`. Sütun başlıkları <th scope="col">, başlık metni <caption> olur;
    dar ekranda tablo yatay kaydırılır (kaydırma bölgesi adlıdır, taşarsa klavyeyle odaklanır).
    Değişkenler: $caption, $header (list<string>), $rows (list<list<string>>).
--}}
<div class="ui-container ui-section-table">
    <x-ui.table :label="$caption !== '' ? $caption : __('site_sections_content.table_label', [], $locale)">
        @if ($caption !== '')
            <x-ui.table.caption>{{ $caption }}</x-ui.table.caption>
        @endif

        <x-ui.table.header>
            <x-ui.table.row>
                @foreach ($header as $heading)
                    <x-ui.table.head>{{ $heading }}</x-ui.table.head>
                @endforeach
            </x-ui.table.row>
        </x-ui.table.header>

        <x-ui.table.body>
            @foreach ($rows as $cells)
                <x-ui.table.row>
                    @foreach ($cells as $index => $cell)
                        <x-ui.table.cell :label="$header[$index]">{{ $cell }}</x-ui.table.cell>
                    @endforeach
                </x-ui.table.row>
            @endforeach
        </x-ui.table.body>
    </x-ui.table>
</div>
