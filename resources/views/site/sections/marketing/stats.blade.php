{{--
    Sayılar: değer ve etiketten oluşan gösterge defteri (gerçek tablo).
    Veri: $uid, $heading, $rows [label, value, unit?, note?], $total [label, value, unit, note]|null
--}}
<x-ui.section.metrics-ledger :id="$uid" :title="$heading" :rows="$rows" :total="$total" />
