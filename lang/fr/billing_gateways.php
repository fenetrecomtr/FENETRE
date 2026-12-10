<?php

return [

    'commands' => [
        'renewed' => 'Renouvellement terminé : :invoiced factures émises, :charged prélèvements lancés, :past_due abonnements en retard, :ended abonnements terminés, :trials essais expirés.',
        'dunning' => 'Relance terminée : :retried nouvelles tentatives, :notices derniers avis, :suspended suspensions, :cancelled résiliations.',
        'reminders' => ':count rappel envoyé.|:count rappels envoyés.',
        'reconciled' => 'Rapprochement terminé : :synced paiements interrogés auprès du prestataire, :fulfilled commandes replanifiées pour exécution, :refunds remboursements en attente retransmis.',
        'ledger_reconciled' => 'Rapprochement du grand livre terminé : :checked paires client/devise vérifiées, :drifted avec un écart.',
        'pruned' => 'Les données de :count événement de paiement ont été purgées.|Les données de :count événements de paiement ont été purgées.',
        'invoice_pdfs' => 'PDF de factures générés : :generated ; en échec : :failed.',
    ],

    'checkout' => [
        /* Ödeme sayfasında kalem adı bulunamadığında gösterilen satır adı. */
        'fallback_item' => 'Commande',
    ],

    'config' => [
        'ok' => 'La configuration des paiements est valide.',
        'unavailable' => 'Le pilote de paiement « :gateway » n’est pas disponible dans cet environnement.',
        'missing' => 'Un paramètre requis pour « :gateway » est manquant : :key',
        'turnstile_missing' => 'La protection anti-robots (Turnstile) est obligatoire, mais sa clé de site ou sa clé secrète n’est pas configurée ; le formulaire de paiement reste fermé.',
        'legal_missing' => 'Aucun lien « :document » pour la langue :locale : publiez la page dans le panneau ou définissez l’adresse dans l’environnement.',
        'documents' => [
            'terms' => 'conditions',
            'privacy' => 'confidentialité',
        ],
        'redirect_origin_missing' => 'L’origine de redirection de la page de paiement « :gateway » ne peut pas être déduite ; la politique de sécurité bloquerait le paiement. Définissez l’origine de redirection.',
    ],

];
