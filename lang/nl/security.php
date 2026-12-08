<?php

return [
    'sudo' => [
        'title' => 'Bevestig uw wachtwoord',
        'description' => 'Deze actie is gevoelig. Voer uw wachtwoord opnieuw in om door te gaan; de bevestiging blijft korte tijd geldig.',
        'confirm' => 'Bevestigen',
        'password' => 'Wachtwoord',
        'helper' => 'Voor gevoelige acties moet u uw wachtwoord opnieuw invoeren.',
        'required' => 'U moet uw wachtwoord opnieuw bevestigen voor deze actie.',
        'failed' => 'Het wachtwoord kon niet worden geverifieerd.',
        'confirmed' => 'Wachtwoord bevestigd.',
    ],
    'mail' => [
        'greeting' => 'Hallo :name,',
        'invitation' => [
            'subject' => 'Uitnodiging voor het beheerpaneel van :brand',
            'intro' => 'Er is voor u een account met de rol :role aangemaakt in het beheerpaneel van :brand. Stel uw wachtwoord in om het te gebruiken.',
            'action' => 'Mijn wachtwoord instellen',
            'expires' => 'Deze link is :hours uur geldig en kan maar één keer worden gebruikt.',
            'ignore' => 'Als u deze uitnodiging niet verwachtte, kunt u deze e-mail negeren.',
        ],
        'reset' => [
            'subject' => 'Link voor wachtwoordherstel van :brand',
            'intro' => 'Een beheerder heeft het herstellen van het wachtwoord van uw account gestart. Stel uw nieuwe wachtwoord in via de onderstaande link.',
            'action' => 'Mijn wachtwoord herstellen',
            'expires' => 'Deze link is :minutes minuten geldig en kan maar één keer worden gebruikt.',
            'ignore' => 'Als u dit niet verwachtte, neem dan contact op met uw beheerder.',
        ],
        'mfa_reset' => [
            'subject' => 'De MFA van uw :brand-account is opnieuw ingesteld',
            'intro' => 'Een beheerder heeft de meerstapsverificatie (MFA) van uw account opnieuw ingesteld. Bij uw volgende aanmelding wordt u gevraagd MFA opnieuw in te stellen.',
            'warning' => 'Als u dit niet verwachtte, wijzig dan uw wachtwoord en informeer direct uw beheerder.',
        ],
        'locked' => [
            'subject' => 'Uw account is tijdelijk vergrendeld',
            'intro' => 'Uw account is tijdelijk vergrendeld vanwege veel mislukte inlogpogingen. Waren deze pogingen van u, dan kunt u het opnieuw proberen wanneer de vergrendeling verloopt; wilt u niet wachten, ontgrendel het account dan direct via de onderstaande link.',
            'action' => 'Account ontgrendelen',
            'expires' => 'Deze link is :minutes minuten geldig.',
            'warning' => 'Waren deze pogingen niet van u, wijzig dan na het ontgrendelen uw wachtwoord en meld het aan uw beheerder.',
        ],
        'email_changed' => [
            'subject' => 'Het e-mailadres van uw :brand-account is gewijzigd',
            'intro' => 'Het e-mailadres dat aan uw account is gekoppeld, is gewijzigd. Dit bericht wordt ter informatie naar uw vorige adres gestuurd.',
            'warning' => 'Hebt u deze wijziging niet zelf doorgevoerd, meld dit dan direct aan uw beheerder.',
        ],
        'new_device' => [
            'subject' => 'Nieuwe aanmelding bij uw :brand-account',
            'intro' => 'Er is zojuist aangemeld bij uw account vanaf een apparaat of browser die we nog niet kenden.',
            'details' => 'IP-adres: :ip — Browser: :agent',
            'warning' => 'Was u dit niet, wijzig dan direct uw wachtwoord en informeer uw beheerder.',
        ],
    ],
    'unlock' => [
        'title' => 'Account ontgrendelen',
        'description' => 'Bevestig om uw account te ontgrendelen. Daarna kunt u zich gewoon aanmelden via de inlogpagina.',
        'confirm' => 'Account ontgrendelen',
    ],
    'alert' => [
        'title' => 'Mislukte aanmeldpogingen op een account',
        'subject' => 'Beveiligingsmelding van :brand',
        'body' => 'Er waren veel mislukte aanmeldpogingen op het account “:name”; het is tijdelijk vergrendeld.',
    ],
];
