<?php

/*
| Temel bileşen metinleri (alan hatası, çip, avatar, ek dosya, dosya yükleme, karakter sayacı, fiyat, zorunlu alan notu, sayı artırıcı).
| Başlık ve düğme etiketleri tr ve en'de Başlık Büyük Harf kuralıyla yazılır; de, fr ve nl kendi yazım kuralındadır.
*/

return [
    'error_prefix' => 'Fout:',
    'chip_remove' => ':label verwijderen',
    'avatar_unknown' => 'Gebruiker',
    'avatar_more' => ':count meer',
    'error_summary_title' => 'Enkele velden in dit formulier moeten worden gecorrigeerd.',
    'captcha_load_error' => 'De veiligheidscontrole kon niet worden geladen. Controleer uw verbinding en uw inhoudsblokkering en laad de pagina opnieuw.',
    'attachments' => 'Bijlagen',
    'attachment_remove' => 'Bijlage verwijderen: :name',
    'attachment_nth' => ':name (bestand :position)',
    'attachment_status' => [
        'uploading' => 'Bezig met uploaden',
        'error' => 'Uploaden mislukt',
    ],
    'upload' => [
        'uploading' => 'Bezig met uploaden: :percent%',
        'done' => 'De bestanden zijn geüpload.',
        'failed' => 'Het bestand kon niet worden geüpload. Controleer het bestandstype en de grootte en probeer het opnieuw.',
        'choose' => 'Bestand kiezen',
        'choose_many' => 'Bestanden kiezen',
        'drop' => 'of sleep bestanden hierheen',
        'rejected' => 'Deze bestanden zijn niet geaccepteerd (type of aantal): :names',
        'progress' => 'Voortgang van het uploaden',
    ],
    'characters' => [
        'truncated' => 'De tekst is ingekort tot de limiet.',
        'limit' => 'Maximaal :max tekens.',
        'remaining' => 'Resterende tekens: :count',
    ],
    'price_was' => 'Vorige prijs:',
    'required_note' => 'Velden met een * zijn verplicht.',
    'stepper' => [
        'decrease' => 'Verlagen',
        'increase' => 'Verhogen',
    ],
    'password' => [
        'show' => 'Wachtwoord tonen',
        'caps_lock' => 'Caps Lock staat aan.',
    ],
];
