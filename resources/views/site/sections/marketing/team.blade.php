{{--
    Ekip: birime göre gruplanan kişi sicili.
    Veri: $uid, $heading, $description, $members [name, role, unit?, meta?, email?, href?, image?]
--}}
<x-ui.section.team-roster :id="$uid" :title="$heading" :description="$description ?: null" :members="$members" />
