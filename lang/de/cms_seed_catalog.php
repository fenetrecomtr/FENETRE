<?php

/*
| Katalog tohum metinleri (plan özetleri) ve tohum yenileme komutunun (`site:seed-refresh`) çıktı metinleri.
*/

return [
    'plans' => [
        'starter' => 'Für kleine Teams, die Vertrieb, Lager und Basisfinanzen an einem Ort bündeln möchten.',
        'business' => 'Für wachsende Betriebe, die zusätzlich Buchhaltung und Projektmanagement benötigen.',
        'enterprise' => 'Für Organisationen mit breitem Bedarf, einschließlich Personalwesen und Automatisierung.',
    ],
    'matrix' => ['group' => 'Module'],
    'refresh' => [
        'description' => 'Aktualisiert alte Beispielbilder und unveränderte Beispielseiten (Standard: Testlauf)',
        'nothing' => 'Es gibt keine alten Beispielinhalte zu aktualisieren.',
        'dry_run' => ':count Änderung geplant. Zum Anwenden --apply angeben.|:count Änderungen geplant. Zum Anwenden --apply angeben.',
        'applied' => ':count Änderung angewendet.|:count Änderungen angewendet.',
        'kind' => 'Art',
        'target' => 'Ziel',
        'art' => 'Bild',
        'page' => 'Seite',
        'plan' => 'Tarifbeschreibung',
        'legal' => 'Rechtsseite',
        'pricing' => 'Preistext',
        'matrix' => 'Vergleichszeile',
        'link' => 'Veralteter Link',
    ],
];
