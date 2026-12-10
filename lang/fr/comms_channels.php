<?php

/*
| Dış kanal altyapısı metinleri: e-posta DNS sağlık denetimi ve kanal komutlarının çıktıları.
*/

return [
    'dns' => [
        'no_domain' => 'Le domaine expéditeur n’a pas pu être déterminé ; renseignez l’adresse e-mail de l’expéditeur ou le domaine DNS dans les paramètres.',
        'spf_missing' => 'Aucun enregistrement SPF trouvé. Ajoutez un enregistrement TXT « v=spf1 » qui autorise vos serveurs d’envoi.',
        'spf_multiple' => 'Plusieurs enregistrements SPF existent. Les destinataires le considèrent comme une erreur ; fusionnez-les en un seul enregistrement.',
        'spf_permissive' => 'L’enregistrement SPF autorise n’importe quel expéditeur. Terminez-le par « ~all » ou « -all ».',
        'spf_ok' => 'L’enregistrement SPF est valide.',
        'dkim_no_selector' => 'Aucun sélecteur DKIM n’est configuré ; ajoutez le sélecteur à vérifier dans les paramètres.',
        'dkim_missing' => 'Aucune clé publique DKIM valide n’a été trouvée pour le sélecteur « :selector ».',
        'dkim_ok' => 'La clé publique DKIM du sélecteur « :selector » est valide.',
        'dmarc_missing' => 'Aucun enregistrement DMARC trouvé. Ajoutez un enregistrement TXT « v=DMARC1 » au nom « _dmarc ».',
        'dmarc_monitoring_only' => 'La politique DMARC est en simple surveillance (« p=none »). Passez à « quarantine » ou « reject » le moment venu.',
        'dmarc_ok' => 'L’enregistrement DMARC est valide et une politique d’application est active.',
    ],
    'commands' => [
        'inbound_not_configured' => 'La boîte de retour n’est pas configurée ; la relève a été ignorée.',
        'inbound_done' => ':read messages lus : :processed traités, :ignored ignorés, :duplicate doublons.',
        'prune_done' => 'Journal d’envoi nettoyé : :bodies_purged contenus vidés, :messages_deleted enregistrements supprimés, :inbound_deleted événements entrants supprimés.',
        'digest_more' => '... et :count notification de plus|... et :count notifications de plus',
        'digests_done' => 'Envoi du récapitulatif quotidien terminé : :count récapitulatif envoyé.|Envoi du récapitulatif quotidien terminé : :count récapitulatifs envoyés.',
        'sms_reports_done' => 'Rapports SMS traités : :processed mis à jour, :ignored ignorés, :duplicate doublons.',
        'dns_check' => 'Contrôle',
        'dns_status' => 'Statut',
        'dns_host' => 'Nom DNS',
        'dns_message' => 'Détails',
    ],
];
