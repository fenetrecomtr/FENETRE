{{--
    Ekip sicili: birim başlıklı, noktalı yönlendirme çizgili liste düzeni (avatar + ad ····· görev + iletişim).
    Kart ızgarası değildir; üyeler okunabilir bir cetvel gibi dizilir. Üyeler `unit` alanına göre gruplanır.

    Kullanım:  <x-ui.section.team-roster :title="..." :members="[['name' => '...', 'role' => '...', 'unit' => '...']]" />
    Props:     eyebrow      Başlığın üstündeki kısa etiket
               title        Başlık (zorunlu)
               description  Başlık altı açıklama
               members      Üyeler (zorunlu): name, role, unit (grup adı; yoksa tek grup), image [src, alt], meta (konum vb.),
                            email (iletişim düğmesi; geçerli e-posta değilse basılmaz). Adı ya da görevi boş üye atılır, hiç üye kalmazsa bölüm basılmaz, href (profil bağlantısı)
               headingTag   h2 (varsayılan) | h3
               id           Kimlik öneki ve kök kimliği (verilmezse başlıktan türetilir; aynı sayfada çakışan önek sıra eki alır)
    Avatar: görsel yoksa adın baş harfleri yazılır (en çok iki harf).
--}}
@use('App\Support\DesignSystem\SectionHeading')
@use('App\Support\DesignSystem\SectionIds')
@use('App\Support\DesignSystem\SectionItems')

@props([
    'eyebrow' => null,
    'title',
    'members' => [],
    'description' => null,
    'headingTag' => 'h2',
    'id' => null,
])

@php
    $tag = SectionHeading::tag($headingTag);
    $uid = SectionIds::make($title, $id);
    // Bölüm içi alt başlıklar bölüm başlığının bir alt seviyesidir (headingTag="h3" verilince birim başlıkları h4 olur).
    $subTag = SectionHeading::below($tag);
    // Adı ya da görevi boş üye atılır; e-posta biçimi geçersizse iletişim düğmesi basılmaz.
    $members = array_map(
        fn (array $member): array => [...$member, 'email' => filter_var($member['email'] ?? null, FILTER_VALIDATE_EMAIL) ?: null],
        SectionItems::keep($members, ['name', 'role']),
    );
    // Birim sırası ilk görünüşe göre korunur; birimi olmayanlar tek grupta toplanır.
    // Konum ve iletişim sütunu en az bir üyede varsa tüm satırlarda yer ayrılır; yönlendirme çizgileri aynı hizada biter.
    $hasMeta = collect($members)->contains(fn (array $member): bool => isset($member['meta']));
    $hasContact = collect($members)->contains(fn (array $member): bool => filled($member['email']));
    $groups = collect($members)->groupBy(fn (array $member): string => (string) ($member['unit'] ?? ''));
@endphp

@if ($members !== [])
    <section id="{{ $uid }}" {{ $attributes->merge(['class' => 'ui-section-team-roster']) }} data-section="team-roster" aria-labelledby="{{ $uid }}-title">
        <div class="ui-container">
            <header class="ui-team-roster-head">
                @if (filled($eyebrow))
                    <p class="ui-sb-eyebrow">{{ $eyebrow }}</p>
                @endif
                <x-ui.heading :level="SectionHeading::level($tag)" size="xl" id="{{ $uid }}-title">{{ $title }}</x-ui.heading>
                <x-ui.badge variant="outline">{{ trans_choice('ds_sections_b.team_count', count($members)) }}</x-ui.badge>
                @if ($description)
                    <p class="ui-sb-lede">{{ $description }}</p>
                @endif
            </header>

            <div class="ui-team-roster-body">
                @foreach ($groups as $unit => $people)
                    <div class="ui-team-roster-group">
                        @if ($unit !== '')
                            <{{ $subTag }} class="ui-team-roster-unit">{{ $unit }}</{{ $subTag }}>
                        @endif

                        <ul class="ui-team-roster-list">
                            @foreach ($people as $member)
                                <li class="ui-team-roster-row">
                                    {{-- Dekoratif: kişinin adı yanında yazılıdır; baş harf ve görsel mantığı tek avatar bileşenindedir. --}}
                                    <x-ui.avatar :name="$member['name']" :src="$member['image']['src'] ?? null" size="lg" decorative />

                                    <div class="ui-team-roster-line">
                                        @isset($member['href'])
                                            <a href="{{ \App\Support\DesignSystem\SafeHref::clean($member['href']) }}" class="ui-team-roster-name hit-area">{{ $member['name'] }}</a>
                                        @else
                                            <span class="ui-team-roster-name">{{ $member['name'] }}</span>
                                        @endisset
                                        <span class="ui-team-roster-leader" aria-hidden="true"></span>
                                        <span class="ui-team-roster-role">{{ $member['role'] }}</span>
                                    </div>

                                    @if ($hasMeta)
                                        <span class="ui-team-roster-meta">{{ $member['meta'] ?? '' }}</span>
                                    @endif

                                    @if ($hasContact)
                                        @if (filled($member['email']))
                                            <a href="mailto:{{ $member['email'] }}" class="ui-team-roster-contact hit-area press chrome" aria-label="{{ __('ds_sections_b.team_contact', ['name' => $member['name']]) }}">
                                                <x-ui.icon name="envelope" size="md" />
                                            </a>
                                        @else
                                            <span class="ui-team-roster-slot" aria-hidden="true"></span>
                                        @endif
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
