{{--
    Vaka çalışmaları: yatay kaydırmalı vaka şeridi.
    Veri: $uid, $heading, $description, $cases [title, client?, tag?, period?, metric?, metric_label?, summary?, href?], $link [label, href]|null
--}}
<x-ui.section.case-study-strip :id="$uid" :title="$heading" :description="$description ?: null" :cases="$cases" :link="$link" />
