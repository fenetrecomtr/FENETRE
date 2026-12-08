{{--
    `contact_form` bloğu: panelde yazılan başlık ve giriş metni + form. Tek başına form sayfası ve iletişim sayfasının varsayılan formu da başlıksız (`$title = ''`) aynı çerçeveyi kullanır.
    Veri: $assets (stil/betik bağlantıları), $title, $intro (boş olabilir), $form (`FormPresenter::make()` çıktısı).
--}}
{!! $assets !!}
<section class="ui-page-body" @if ($title !== '') aria-labelledby="{{ $form['id'] }}-title" @endif>
    <div class="ui-measure">
        @if ($title !== '')
            <x-ui.heading level="2" id="{{ $form['id'] }}-title">{{ $title }}</x-ui.heading>
        @endif

        @if ($intro !== '')
            <x-ui.text tone="muted">{!! nl2br(e($intro)) !!}</x-ui.text>
        @endif

        @include('site.forms.form', ['form' => $form])
    </div>
</section>
