<?php

/*
| Genel site formları: alan etiketleri, doğrulama ve hata iletileri. İçerik (sayfa/yazı) çevirileri veritabanındadır.
*/

return [
    'forms' => [
        'fields' => [
            'name' => 'Voor- en achternaam',
            'email' => 'E-mailadres',
            'phone' => 'Telefoon',
            'company' => 'Bedrijf',
            'subject' => 'Onderwerp',
            'message' => 'Uw bericht',
            'consent' => 'Toestemming',
        ],
        'errors' => [
            'token' => 'Het formulier is verlopen of kon niet worden gecontroleerd. Laad de pagina opnieuw en probeer het nog eens.',
            'captcha' => 'De botcontrole is mislukt. Laad de pagina opnieuw en probeer het nog eens.',
            'rate_limited' => 'Te veel verzendingen in korte tijd. Wacht even en probeer het opnieuw.',
        ],
        'validation' => [
            'required' => 'Het veld :attribute is verplicht.',
            'email' => 'Voer een geldig e-mailadres in.',
            'max' => 'Het veld :attribute mag maximaal :max tekens bevatten.',
            'min' => 'Het veld :attribute moet minimaal :min tekens bevatten.',
            'accepted' => 'U moet akkoord gaan om verder te gaan.',
            'phone' => 'Voer een geldig telefoonnummer in met landcode (bijvoorbeeld +31 …).',
        ],
    ],
];
