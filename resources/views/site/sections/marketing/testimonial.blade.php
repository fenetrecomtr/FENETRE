{{--
    Müşteri görüşü: tek kartlı alıntı yığını.
    Veri: $uid, $heading, $item [quote, name, role, avatar]
--}}
<x-ui.section.testimonial-stack :id="$uid" :title="$heading" :items="[$item]" />
