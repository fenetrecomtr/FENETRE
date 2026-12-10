<?php

/*
| Site araması: sonuç sayfası ve arama formu metinleri, arama durumu, tür etiketleri, dizin komutu çıktısı ve llms.txt bölüm başlıkları.
*/

return [
    'status' => '{0} Keine Ergebnisse|{1} 1 Ergebnis|[2,*] :count Ergebnisse',
    'types' => [
        'page' => 'Seiten',
        'post' => 'Beiträge',
        'catalog' => 'Module und Tarife',
        'faq' => 'Häufig gestellte Fragen',
    ],
    'form' => [
        'label' => 'Auf der Website suchen',
        'placeholder' => 'Seiten, Beiträge, Module oder Fragen suchen…',
        'submit' => 'Suchen',
    ],
    // Komut paletinin boş sorguda gösterdiği hedeflerin grup başlığı (hedefler panel menüsünden gelir).
    'suggestions' => 'Vorgeschlagene Seiten',
    'filters' => [
        'label' => 'Ergebnistypen',
        'all' => 'Alle',
    ],
    'results' => [
        'show_all' => 'Alle anzeigen (:count)',
        'pagination' => 'Seiten der Suchergebnisse',
    ],
    'idle' => [
        'title' => 'Wonach suchen Sie?',
        'description' => 'Sie können Seiten, Beiträge, Module, Tarife und häufig gestellte Fragen durchsuchen.',
    ],
    'too_short' => [
        'title' => 'Suchbegriff zu kurz',
        'description' => 'Geben Sie mindestens :min Zeichen ein, um zu suchen.',
    ],
    'empty' => [
        'title' => 'Keine Ergebnisse gefunden',
        'description' => 'Zu Ihrer Suche gibt es keine passenden Inhalte. Prüfen Sie die Schreibweise oder versuchen Sie es mit allgemeineren Begriffen. Sie können auch die folgenden Seiten durchstöbern.',
    ],
    'console' => [
        'done' => 'Suchindex neu aufgebaut: :count Dokument.|Suchindex neu aufgebaut: :count Dokumente.',
        'failed' => 'Der Suchindex konnte nicht neu aufgebaut werden: :reason',
    ],
    // llms.txt bölüm başlıkları (site içeriği kaynakları).
    'llms' => [
        'pages' => 'Seiten',
        'posts' => 'Blog',
        'faq' => 'Häufig gestellte Fragen',
    ],
];
