{{--
    Modül dizini: tasarım sisteminin `services-index` bölümü; her satır modülün profiline bağlanır (profil yayımdaysa).
    Veri: $assets, $uid, $title, $titleHidden, $intro, $items ([title, description, href, meta, icon]).
--}}
{!! $assets !!}
<x-ui.section.services-index :id="$uid" :title="$title" :title-hidden="$titleHidden" :description="$intro" :items="$items" />
