{{--
    `contact_form` bloğu: panelde yazılan başlık ve giriş metni + form. Tek başına form sayfası ve iletişim sayfasının varsayılan formu da başlıksız (`$title = ''`) aynı çerçeveyi kullanır.
    Veri: $assets (stil/betik bağlantıları), $title, $intro (boş olabilir), $form (`FormPresenter::make()` çıktısı).
--}}
{!! $assets !!}
<section class="ui-page-body" @if ($title !== '') aria-labelledby="{{ $form['id'] }}-title" @endif>
    <div class="ui-measure">
        {{-- Form kenarlıklı kartın içindedir (iletişim bilgileri kartıyla aynı kalıp): başlık + giriş kart başlığıdır, form kart içeriğidir. --}}
        <x-ui.card>
            @if ($title !== '' || $intro !== '')
                <x-ui.card.header>
                    @if ($title !== '')
                        <x-ui.card.title as="h2" id="{{ $form['id'] }}-title">{{ $title }}</x-ui.card.title>
                    @endif

                    @if ($intro !== '')
                        <x-ui.card.description>{!! nl2br(e($intro)) !!}</x-ui.card.description>
                    @endif
                </x-ui.card.header>
            @endif

            <x-ui.card.content>
                @include('site.forms.form', ['form' => $form])
            </x-ui.card.content>
        </x-ui.card>
    </div>
</section>
