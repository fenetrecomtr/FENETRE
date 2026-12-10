<?php

use Tests\Architecture\LangCatalog;

/*
| Almanca büyük harf kuralı (tasarım sistemi, genel site ve operasyon paneli metinleri): Almancada başlık biçimi yoktur. İlk sözcük ve adlar büyük
| yazılır; edat, bağlaç, tanımlık ve etiket sonundaki mastar küçük kalır ("Code anzeigen"). Adlaşmış mastar ("Zum Öffnen",
| "Schnelles Öffnen") ve cümle/bölüm başı büyük harfi doğrudur.
*/

/** Kurala aykırı büyük harfli sözcükler. */
function germanCaseOffences(string $text): array
{
    $minor = 'Und|Oder|In|Im|An|Am|Auf|Aus|Bei|Mit|Nach|Von|Zu|Zur|Zum|Für|Über|Unter|Vor|Neben|Ohne|Um|Nicht|Noch|Des|Dem|Den|Der|Die|Das|Ein|Eine|Einen|Wird|Ist|Sind|Voller|Neue|Verwenden';
    $verbs = 'Anzeigen|Öffnen|Suchen|Zurücksetzen|Auswählen|Anlegen|Versuchen|Entfernen|Speichern|Löschen|Erstellen|Bearbeiten|Kopieren|Herunterladen|Hochladen|Verwenden';

    preg_match_all('/(?<=[\p{L}\p{N}] )(?:'.$minor.')(?![\p{L}\/-])/u', $text, $words);
    preg_match_all('/(?<![\p{L}-])(?!(?:Zum|Beim|Das|Ein|Schnelles|Erneutes) )\p{Lu}\p{Ll}+ ((?:'.$verbs.'))$/u', $text, $endings);

    return [...$words[0], ...$endings[1]];
}

it('writes German labels of the design system and the site in German case', function () {
    $offences = [];

    foreach (LangCatalog::entries('de') as $key => $value) {
        if (preg_match('/^(?:ds\w*|site|site_search|site_chrome|ops_panel)\./', (string) $key) === 1 && is_string($value) && germanCaseOffences($value) !== []) {
            $offences[$key] = $value;
        }
    }

    expect($offences)->toBe([]);
});

it('detects title case in German text (rule self-check)', function () {
    expect(germanCaseOffences('Code Anzeigen'))->toBe(['Anzeigen'])
        ->and(germanCaseOffences('Vorschau in Voller Breite'))->toBe(['Voller'])
        ->and(germanCaseOffences('Details Neben Dem Bild'))->toBe(['Neben', 'Dem'])
        ->and(germanCaseOffences('Code anzeigen'))->toBe([])
        ->and(germanCaseOffences('Zum Öffnen'))->toBe([])
        ->and(germanCaseOffences('Schnelles Öffnen'))->toBe([])
        ->and(germanCaseOffences('Gespeichert. Die Liste ist aktuell.'))->toBe([]);
});
