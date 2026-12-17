{{--
    SSS (bölünmüş): solda yapışkan başlık + yardım notu, sağda <details> akordeonu.
    Tamamen JS'siz çalışır (yerel details/summary); `group` ile aynı anda tek madde açık kalır (details[name]). Akordeon `x-ui.accordion` bileşenidir (flush); JS varsa ok tuşlarıyla gezinme `uiAccordion`'dan gelir.

    Kullanım:  <x-ui.section.faq-split :title="..." :items="[['question' => '...', 'answer' => '...']]" />
    Props:     title        Başlık (zorunlu)
               description  Başlık altı açıklama
               items        Sorular (zorunlu): question, answer (düz metin; boş satırla paragraf ayrılır; `html` ise zengin metin), open (bool, başlangıçta açık;
                            `group` açıkken birden çok soru `open` ise tarayıcı yalnız sonuncuyu açık tutar). Soru ya da cevabı boş öğe atılır; hiç öğe kalmazsa bölüm basılmaz
               html         true ise cevaplar zengin metindir ve bileşen içinde ayrıca süzülür (`RichTextSanitizer`: betik, olay işleyicisi, güvensiz bağlantı atılır),
                            sonra `ui.prose` içinde basılır; çağıranın önceden süzmesi gerekmez, ham HTML güvenle verilebilir (varsayılan false)
               framed       true (varsayılan) bölüm üst/alt çizgi taşır; false ise çizgisiz (blok sarmalayıcısı içinde)
               actions      Başlık ve açıklamanın altındaki eylem düğmeleri (bkz. shared/b-actions: label, href, variant, icon, external)
               help         Sol alt yardım notu: [title, text, actions => (bkz. shared/b-actions)]
               group        true ise tek madde açık kalır (grup adı bölüm kimliğidir); metin verilirse o grup adı kullanılır (varsayılan false)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'title',
    'items' => [],
    'description' => null,
    'actions' => [],
    'help' => null,
    'group' => false,
    'html' => false,
    'framed' => true,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Zorunlu alanı eksik soru atılır; hiç soru kalmazsa bölüm basılmaz.
    $items = SectionItems::keep($items, ['question', 'answer']);
    $helpTitleId = $uid.'-help';
    $groupName = $group === true ? $uid : (is_string($group) && $group !== '' ? $group : null);
@endphp

@if ($items !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-faq-split']) }} data-section="faq-split" data-framed="{{ $framed ? 'true' : 'false' }}" aria-labelledby="{{ $uid }}-title">
        <div class="ui-container ui-faq-split-grid">
            {{-- Sol kolon: kaydırırken ekranda kalır --}}
            <div class="ui-faq-split-aside">
                <p class="ui-sb-eyebrow">{{ trans_choice('ds_sections_b.faq_count', count($items)) }}</p>
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                @if ($description)
                    <p class="ui-sb-lede">{{ $description }}</p>
                @endif
                <x-ui.section.shared.b-actions :actions="$actions" />

                @if ($help)
                    <div class="ui-faq-split-help" role="group" aria-labelledby="{{ $helpTitleId }}">
                        <p class="ui-faq-split-help-title" id="{{ $helpTitleId }}">{{ $help['title'] }}</p>
                        @isset($help['text'])
                            <p class="ui-faq-split-help-text">{{ $help['text'] }}</p>
                        @endisset
                        <x-ui.section.shared.b-actions :actions="$help['actions'] ?? []" />
                    </div>
                @endif
            </div>

            {{-- Sağ kolon: akordeon (x-ui.accordion: yerel details, grup adı ve klavye gezinmesi tek bileşenden) --}}
            <x-ui.accordion variant="flush" :group="$groupName">
                @foreach ($items as $item)
                    <x-ui.accordion.item :title="$item['question']" :open="(bool) ($item['open'] ?? false)">
                        <div class="ui-faq-split-answer">
                            @if ($html)
                                <x-ui.prose size="sm">{!! app(\App\Site\Blocks\RichTextSanitizer::class)->clean((string) $item['answer']) !!}</x-ui.prose>
                            @else
                                @foreach (preg_split('/\R{2,}/', trim((string) $item['answer'])) as $paragraph)
                                    <p>{{ $paragraph }}</p>
                                @endforeach
                            @endif
                        </div>
                    </x-ui.accordion.item>
                @endforeach
            </x-ui.accordion>
        </div>
    </section>
@endif
