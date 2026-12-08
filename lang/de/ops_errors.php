<?php

/*
| Texte der Fehlerseiten (403, 404, 410, 419, 429, 500, 503 und die allgemeinen 4xx/5xx-Ersatztexte). Titel in Title Case,
| Meldungen als normale Sätze. Kein Text enthält eine Marke, einen Domainnamen oder technische Details.
*/

return [
    'reference' => 'Referenz',
    '403' => ['title' => 'Zugriff Verweigert', 'message' => 'Sie haben keine Berechtigung, diese Seite anzuzeigen.'],
    '404' => ['title' => 'Seite Nicht Gefunden', 'message' => 'Die gesuchte Seite wurde nicht gefunden oder möglicherweise entfernt.'],
    '410' => ['title' => 'Inhalt Entfernt', 'message' => 'Der gesuchte Inhalt wurde dauerhaft entfernt und ist nicht mehr verfügbar.'],
    '419' => ['title' => 'Sitzung Abgelaufen', 'message' => 'Ihre Sitzung ist abgelaufen, weil die Seite zu lange geöffnet war. Laden Sie die Seite neu und versuchen Sie es erneut.'],
    '429' => ['title' => 'Zu Viele Anfragen', 'message' => 'Sie haben in kurzer Zeit zu viele Anfragen gesendet. Warten Sie einen Moment und versuchen Sie es erneut.'],
    '500' => ['title' => 'Es Ist Ein Fehler Aufgetreten', 'message' => 'Bei der Verarbeitung Ihrer Anfrage ist ein unerwarteter Fehler aufgetreten. Wenn das Problem weiterhin besteht, geben Sie dem Support die untenstehende Referenz.'],
    '503' => ['title' => 'Kurze Wartungspause', 'message' => 'Der Dienst ist derzeit nicht erreichbar. Bitte versuchen Sie es in Kürze erneut.'],
    '4xx' => ['title' => 'Anfrage Nicht Abgeschlossen', 'message' => 'Ihre Anfrage konnte nicht verarbeitet werden. Prüfen Sie die Angaben und versuchen Sie es erneut.'],
    '5xx' => ['title' => 'Serverfehler', 'message' => 'Der Server kann Ihre Anfrage derzeit nicht bearbeiten. Bitte versuchen Sie es in einem Moment erneut.'],
];
