<?php

use App\Filament\Forms\Cms\ReferenceOptions;
use App\Models\Cms\Tag;

/*
| Blok editörü başvuru seçicisi: açılış listesi sınırlıdır; fazlası sunucu tarafı aramayla bulunur ve seçili kayıtların
| etiketi listenin dışında kalsa da çözülür (kayıtlı değer doğrulamadan düşmez).
*/

function makeTag(string $name): Tag
{
    return Tag::query()->create(['name' => ['tr' => $name, 'en' => $name], 'slug' => ['tr' => str($name)->slug()->toString(), 'en' => str($name)->slug()->toString()]]);
}

it('finds a record beyond the opening list by searching its name', function () {
    foreach (range(1, 55) as $number) {
        makeTag('Etiket '.$number);
    }
    $late = makeTag('Nadir Konu');

    expect(ReferenceOptions::for('cms_tags,id'))->toHaveCount(50)->not->toHaveKey($late->getKey())
        ->and(ReferenceOptions::search('cms_tags,id', 'nadir'))->toBe([$late->getKey() => 'Nadir Konu']);
});

it('resolves labels of selected records outside the opening list', function () {
    foreach (range(1, 55) as $number) {
        makeTag('Etiket '.$number);
    }
    $late = makeTag('Nadir Konu');

    expect(ReferenceOptions::labels('cms_tags,id', [$late->getKey()]))->toBe([$late->getKey() => 'Nadir Konu'])
        ->and(ReferenceOptions::labels('cms_tags,id', []))->toBe([])
        ->and(ReferenceOptions::search('unknown_table,id', 'x'))->toBe([]);
});

it('treats wildcard characters in the search term literally', function () {
    makeTag('Yuzde');

    expect(ReferenceOptions::search('cms_tags,id', '%'))->toBe([]);
});
