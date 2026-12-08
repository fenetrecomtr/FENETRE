<?php

return [
    'sudo' => [
        'title' => 'Passwort bestätigen',
        'description' => 'Diese Aktion ist sensibel. Geben Sie Ihr Passwort erneut ein, um fortzufahren; die Bestätigung bleibt kurze Zeit gültig.',
        'confirm' => 'Bestätigen',
        'password' => 'Passwort',
        'helper' => 'Für sensible Aktionen müssen Sie Ihr Passwort erneut eingeben.',
        'required' => 'Für diese Aktion müssen Sie Ihr Passwort erneut bestätigen.',
        'failed' => 'Das Passwort konnte nicht bestätigt werden.',
        'confirmed' => 'Passwort bestätigt.',
    ],
    'mail' => [
        'greeting' => 'Hallo :name,',
        'invitation' => [
            'subject' => 'Einladung zum Verwaltungsbereich von :brand',
            'intro' => 'Für Sie wurde ein Konto mit der Rolle „:role“ im Verwaltungsbereich von :brand angelegt. Legen Sie Ihr Passwort fest, um es zu nutzen.',
            'action' => 'Passwort festlegen',
            'expires' => 'Dieser Link ist :hours Stunden gültig und kann nur einmal verwendet werden.',
            'ignore' => 'Wenn Sie diese Einladung nicht erwartet haben, können Sie diese E-Mail ignorieren.',
        ],
        'reset' => [
            'subject' => 'Link zum Zurücksetzen Ihres Passworts bei :brand',
            'intro' => 'Ein Administrator hat das Zurücksetzen des Passworts für Ihr Konto veranlasst. Legen Sie Ihr neues Passwort über den folgenden Link fest.',
            'action' => 'Passwort zurücksetzen',
            'expires' => 'Dieser Link ist :minutes Minuten gültig und kann nur einmal verwendet werden.',
            'ignore' => 'Wenn Sie dies nicht erwartet haben, wenden Sie sich bitte an Ihren Administrator.',
        ],
        'mfa_reset' => [
            'subject' => 'MFA Ihres Kontos bei :brand wurde zurückgesetzt',
            'intro' => 'Ein Administrator hat die Multi-Faktor-Authentifizierung (MFA) Ihres Kontos zurückgesetzt. Bei der nächsten Anmeldung werden Sie aufgefordert, MFA neu einzurichten.',
            'warning' => 'Wenn Sie dies nicht erwartet haben, ändern Sie Ihr Passwort und informieren Sie sofort Ihren Administrator.',
        ],
        'locked' => [
            'subject' => 'Ihr Konto wurde vorübergehend gesperrt',
            'intro' => 'Ihr Konto wurde wegen zahlreicher fehlgeschlagener Anmeldeversuche vorübergehend gesperrt. Waren diese Versuche von Ihnen, können Sie es nach Ablauf der Sperre erneut versuchen; möchten Sie nicht warten, entsperren Sie das Konto sofort über den folgenden Link.',
            'action' => 'Konto entsperren',
            'expires' => 'Dieser Link ist :minutes Minuten gültig.',
            'warning' => 'Falls diese Versuche nicht von Ihnen stammen, ändern Sie nach dem Entsperren Ihr Passwort und informieren Sie Ihren Administrator.',
        ],
        'email_changed' => [
            'subject' => 'Die E-Mail-Adresse Ihres :brand-Kontos wurde geändert',
            'intro' => 'Die mit Ihrem Konto verknüpfte E-Mail-Adresse wurde geändert. Diese Nachricht geht zur Information an Ihre bisherige Adresse.',
            'warning' => 'Falls Sie diese Änderung nicht vorgenommen haben, informieren Sie umgehend Ihren Administrator.',
        ],
        'new_device' => [
            'subject' => 'Neue Anmeldung bei Ihrem Konto von :brand',
            'intro' => 'Ihr Konto wurde soeben von einem Gerät oder Browser aus verwendet, der bisher nicht bekannt war.',
            'details' => 'IP-Adresse: :ip — Browser: :agent',
            'warning' => 'Wenn Sie das nicht waren, ändern Sie sofort Ihr Passwort und informieren Sie Ihren Administrator.',
        ],
    ],
    'unlock' => [
        'title' => 'Konto entsperren',
        'description' => 'Bestätigen Sie, um Ihr Konto zu entsperren. Anschließend können Sie sich wie gewohnt auf der Anmeldeseite anmelden.',
        'confirm' => 'Konto entsperren',
    ],
    'alert' => [
        'title' => 'Fehlgeschlagene Anmeldeversuche bei einem Konto',
        'subject' => 'Sicherheitswarnung von :brand',
        'body' => 'Beim Konto „:name“ gab es viele fehlgeschlagene Anmeldeversuche; es wurde vorübergehend gesperrt.',
    ],
];
