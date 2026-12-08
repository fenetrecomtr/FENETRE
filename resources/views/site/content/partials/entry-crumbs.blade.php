{{--
    Giriş (hero) bloğuyla başlayan iç sayfanın ekmek kırıntısı: sayfa başlığı basılmadığı için yol bloğun üstünde durur
    (her iç sayfada ekmek kırıntısı sözleşmesi). Yalnız kök öğeden oluşan yol (ana sayfa) basılmaz.
    Değişkenler: $crumbs.
--}}
@if (count($crumbs ?? []) > 1)
    <div class="ui-container ui-entry-crumbs">
        <x-ui.breadcrumb :items="$crumbs" />
    </div>
@endif
