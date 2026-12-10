{{--
    Hero bloğu: görsel varsa ürün sahneli hero (başlık metni + çerçeveli görsel), yoksa tipografik manifesto hero.
    Başlık etiketi sayfadaki konumuna göre h1/h2'dir (Marketing\Support\EntryHeading).
    Veri: $uid, $title, $eyebrow, $subtitle, $actions, $image {src, alt, width, height}|null, $headingTag;
    $map {core, nodes, labels}|null (doluysa sistem haritalı giriş), $assets (haritanın stil bağlantısı), $wordmark (marka adı; haritalı girişte üstte çizgi yazı);
    görsel varsa $notes [title, text] ve $caption, yoksa $clauses ve $meta [label, value]
--}}
@if ($map)
    {{ $assets }}
    {{-- Sistem haritası: ortalanmış üst yazı ve altında düğüm haritası; harita süstür, düğümler metin ikizinde listelenir. --}}
    <x-ui.section.hero-system
        :id="$uid"
        :title="$title"
        :eyebrow="$eyebrow ?: null"
        :description="$subtitle ?: null"
        :actions="$actions"
        :core="$map['core']"
        :nodes="$map['nodes']"
        :labels="$map['labels']"
        :caption="$caption ?: null"
        :wordmark="$wordmark"
        :heading-tag="$headingTag"
    />
@elseif ($image)
    {{-- İlk ekran görseli: tasarım sistemi bileşeni `fetchpriority="high"` ile basar; boyutlar yerleşim kaymasını önler. --}}
    <x-ui.section.hero-product
        :id="$uid"
        :title="$title"
        :eyebrow="$eyebrow ?: null"
        :description="$subtitle ?: null"
        :actions="$actions"
        :image="$image"
        :notes="$notes"
        :caption="$caption ?: null"
        :heading-tag="$headingTag"
    />
@else
    <x-ui.section.hero-manifesto
        :id="$uid"
        :title="$title"
        :eyebrow="$eyebrow ?: null"
        :description="$subtitle ?: null"
        :clauses="$clauses"
        :meta="$meta"
        :heading-tag="$headingTag"
    >
        @if (count($actions) > 0)
            <x-slot:actions>
                <x-ui.section.shared.b-actions :actions="$actions" />
            </x-slot:actions>
        @endif
    </x-ui.section.hero-manifesto>
@endif
