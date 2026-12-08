<?php

/*
| Filament paket çevirisinin eksik anahtarları (paket bu dilde tamamlanmamış); Laravel'in lang/vendor mekanizmasıyla paket dosyasına eklenir.
| Denetim: php artisan lang:check --vendor
*/

return [
    'field' => [
        'instructions' => 'Appuyez sur la flèche du bas pour parcourir les résultats. Utilisez les flèches du haut et du bas pour passer d\'un résultat à l\'autre, et la touche Tabulation pour accéder aux actions des résultats. Appuyez sur Échap pour fermer les résultats.',
    ],
    'results_label' => 'Résultats de la recherche globale',
    'results_count' => '{0} Aucun résultat affiché.|{1} :count résultat affiché.|[2,*] :count résultats affichés.',
    'loading_message' => 'Recherche en cours...',
    'failure_message' => 'La recherche n\'a pas abouti. Rechargez la page pour réessayer.',
];
