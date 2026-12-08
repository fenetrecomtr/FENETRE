{{--
    SSS: soru/cevap listesini akordeon olarak basar (JS'siz tam çalışır).
    Props:  items    [['question' => '…', 'answer' => '…'], …] — metinler kaçışlıdır (HTML basılmaz)
            variant  accordion varyantı (default | separated | flush)
            group    verilirse aynı anda yalnız bir soru açık kalır (accordion `group`)
            open     başlangıçta açık olacak sorunun sırası (0'dan; null = hepsi kapalı)
    Schema.org JSON-LD bu bileşende üretilmez; yapılandırılmış veri panelden yönetilir.
--}}
@props([
    'items' => [],
    'variant' => 'default',
    'group' => null,
    'open' => null,
])

<x-ui.accordion :variant="$variant" :group="$group" {{ $attributes->merge(['class' => 'ui-faq']) }}>
    @foreach ($items as $index => $item)
        <x-ui.accordion.item :title="$item['question']" :open="$open === $index">
            <p>{{ $item['answer'] }}</p>
        </x-ui.accordion.item>
    @endforeach
</x-ui.accordion>
