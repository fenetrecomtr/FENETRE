<?php

/*
| Textes de l’interface du portail d’assistance public (/support) et de la page d’état publique (/status).
| Les noms de champs et attributs de validation se trouvent dans `support_portal`, le vocabulaire d’état, d’incident et d’e-mail dans `monitoring_status`.
*/

return [
    'support' => [
        'script_wait' => 'Le formulaire se prépare. Si le bouton reste désactivé, vérifiez votre connexion et rechargez la page ; votre saisie reste sur cette page.',
        'request_error' => [
            'network' => 'La demande n’a pas pu être envoyée. Vérifiez votre connexion et réessayez ; votre saisie est conservée.',
            'offline' => 'Vous êtes hors ligne. Réessayez lorsque la connexion sera rétablie ; votre saisie est conservée.',
            'expired' => 'Cette page a expiré. Rechargez-la pour continuer.',
            'throttled' => 'Trop de tentatives en peu de temps. Patientez un instant puis réessayez.',
            'server' => 'L’opération n’a pas pu aboutir. Réessayez dans un instant ; votre saisie est conservée.',
            'retry' => 'Réessayer',
            'reload' => 'Recharger la page',
        ],
        'home' => [
            'title' => 'Centre d’assistance',
            'description' => 'Envoyez-nous ici votre question ou votre demande. Pendant la saisie de l’objet, les articles d’aide suggérés apportent souvent une réponse immédiate.',
            'form' => [
                'title' => 'Créer une demande d’assistance',
                'description' => 'Plus votre description est détaillée, plus notre réponse sera rapide.',
                'optional' => 'Informations facultatives',
                'help' => [
                    'subject' => 'Résumez votre problème en quelques mots.',
                    'body' => 'Décrivez ce que vous tentiez de faire, ce qui s’est passé et le message d’erreur éventuel.',
                    'domain' => 'Le domaine concerné par le problème, par exemple example.com.',
                    'license_key' => 'Si elle est vérifiée, votre demande est liée à votre licence ; sinon, elle est ignorée.',
                    'attachments' => 'Jusqu’à :count fichiers. Les fichiers qui échouent au contrôle de sécurité ne sont pas acceptés.',
                ],
                'consent' => 'J’accepte que mes données personnelles soient traitées afin de répondre à ma demande.',
                'submit' => 'Envoyer la demande',
                'noscript' => 'La vérification anti-robot nécessite JavaScript. Activez JavaScript pour envoyer le formulaire ou adressez votre demande par e-mail.',
            ],
            'suggestions' => [
                'title' => 'À consulter d’abord',
                'description' => 'Ces articles sur votre sujet peuvent résoudre le problème.',
                'dismiss' => 'Pas utile',
            ],
            'aside_label' => 'Aide et contact',
            'lookup' => [
                'title' => 'Retrouver mes demandes',
                'description' => 'Saisissez votre adresse e-mail ; nous vous enverrons un lien vers vos demandes récentes.',
                'submit' => 'Envoyer le lien',
                'sent' => 'Si une demande existe pour cette adresse, nous avons envoyé un lien valable :hours heures. Vérifiez votre boîte de réception et vos courriers indésirables.',
                'noscript' => 'La vérification anti-robot nécessite JavaScript. Activez JavaScript pour demander un lien.',
            ],
            'status' => [
                'title' => 'État du système',
                'description' => 'Consultez l’état actuel de nos services et les annonces de maintenance.',
                'open' => 'Ouvrir la page d’état',
            ],
            'contact' => [
                'title' => 'Autres moyens',
                'description' => 'Vous pouvez aussi nous joindre directement.',
            ],
        ],
        'received' => [
            'title' => 'Demande reçue',
            'description' => 'Votre demande est parvenue à l’équipe d’assistance. Un e-mail contenant votre numéro de demande et votre lien de suivi vous sera envoyé sous peu.',
            'reference' => 'Votre numéro de demande',
            'next' => [
                'title' => 'Prochaines étapes',
                'steps' => [
                    'confirm' => [
                        'title' => 'E-mail de confirmation',
                        'description' => 'Vous recevez un e-mail avec votre numéro de demande et votre lien de suivi.',
                    ],
                    'review' => [
                        'title' => 'Examen par l’équipe',
                        'description' => 'Notre équipe d’assistance examine votre demande et vous demande des précisions si nécessaire.',
                    ],
                    'reply' => [
                        'title' => 'Réponse',
                        'description' => 'Les réponses arrivent par e-mail ; vous pouvez poursuivre l’échange depuis le même lien.',
                    ],
                ],
            ],
            'rejected' => [
                'title' => 'Certaines pièces jointes n’ont pas été ajoutées',
                'description' => 'Ces fichiers n’ont pas été joints à votre demande, car ils ont échoué au contrôle de sécurité.',
            ],
            'back' => 'Retour au centre d’assistance',
        ],
        'tickets' => [
            'title' => 'Mes demandes',
            'description' => 'Demandes ouvertes au cours des :days derniers jours. Sélectionnez-en une pour voir le détail et les échanges.',
            'columns' => [
                'number' => 'N°',
                'subject' => 'Objet',
                'status' => 'Statut',
                'updated' => 'Dernière mise à jour',
            ],
            'new' => 'Créer une nouvelle demande',
            'empty' => [
                'title' => 'Aucune demande trouvée',
                'description' => 'Il n’y a aucune demande récente pour cette adresse.',
            ],
        ],
        'ticket' => [
            'page_title' => 'Demande :number',
            'details' => 'Détails de la demande',
            'fields' => [
                'number' => 'Numéro de demande',
                'status' => 'Statut',
                'type' => 'Type',
                'opened' => 'Ouverture',
                'updated' => 'Dernière activité',
            ],
            'conversation' => [
                'title' => 'Échanges',
                'you' => 'Vous',
                'redacted' => 'Ce message a été supprimé pour des raisons de confidentialité.',
                'empty' => 'Cette demande ne contient pas encore de message à afficher.',
            ],
            'reply' => [
                'title' => 'Écrire une réponse',
                'help' => 'Votre réponse est transmise par e-mail à l’équipe d’assistance.',
                'submit' => 'Envoyer la réponse',
                'sent' => 'Votre réponse a été envoyée. Nous reviendrons vers vous dès que possible.',
                'resolve' => 'Mon problème est résolu',
                'resolve_help' => 'Si votre problème est réglé, vous pouvez marquer la demande comme résolue.',
            ],
            'status' => [
                'new' => 'Reçue',
                'open' => 'En cours de traitement',
                'pending' => 'En attente de votre réponse',
                'on_hold' => 'En attente',
                'resolved' => 'Résolue',
                'closed' => 'Clôturée',
                'merged' => 'Clôturée',
            ],
        ],
        'csat' => [
            'title' => 'Enquête de satisfaction',
            'description' => 'Votre avis nous aide à améliorer notre service.',
            'ticket' => 'Demande :number',
            'question' => 'Dans quelle mesure êtes-vous satisfait de la résolution de votre demande ?',
            'scale' => [
                'low' => 'Pas du tout satisfait',
                'high' => 'Très satisfait',
            ],
            'comment' => 'Votre commentaire',
            'comment_help' => ':max caractères au maximum.',
            'choose_rating' => 'Veuillez choisir une note.',
            'submit' => 'Envoyer la note',
            'thanks' => [
                'title' => 'Merci',
                'description' => 'Votre avis a été enregistré.',
                'badge' => 'Merci',
            ],
            'invalid' => [
                'title' => 'Lien non valide',
                'description' => 'Ce lien d’enquête est invalide ou a expiré.',
                'badge' => 'Lien non valide',
            ],
        ],
        'denied' => [
            'title' => 'Ce lien ne peut pas être ouvert',
            'description' => 'Le lien est peut-être invalide, expiré ou révoqué. Vous pouvez demander un nouveau lien avec votre adresse e-mail ci-dessous.',
        ],
    ],

    'status' => [
        'overall' => [
            'operational' => 'Tous les systèmes fonctionnent normalement.',
            'degraded' => 'Certains services connaissent des performances dégradées.',
            'partial_outage' => 'Certains services connaissent une interruption.',
            'major_outage' => 'Les services connaissent une panne majeure.',
            'maintenance' => 'Une maintenance planifiée est en cours.',
        ],
        'updated' => "Dernière mise à jour\u{00A0}: :time",
        'strip' => [
            'label' => 'Résumé de l’état des composants',
        ],
        'components' => [
            'title' => 'Services',
            'uptime' => ':percent de disponibilité',
            'no_data' => 'Aucune mesure pour le moment',
        ],
        'bars' => [
            'summary' => 'État quotidien des :days derniers jours',
            'older' => 'il y a :days jours',
            'today' => 'Aujourd’hui',
            'no_data' => 'Aucune donnée',
            'details' => 'Détails par jour',
            'columns' => [
                'day' => 'Jour',
                'status' => 'État',
                'downtime' => 'Interruption',
            ],
            'minutes' => ':count min',
            'clear' => 'Aucune interruption n’a été enregistrée au cours des :days derniers jours.',
        ],
        'incidents' => [
            'active' => [
                'title' => 'Incidents en cours',
                'none' => 'Aucun incident n’est en cours pour le moment.',
            ],
            'recent' => [
                'title' => 'Incidents passés',
                'none' => 'Aucun incident n’a été résolu au cours des :days derniers jours.',
            ],
            'started' => 'Début',
            'resolved' => 'Résolution',
            'impact' => 'Incidence',
            'updates' => 'Mises à jour',
            'no_updates' => 'Aucune mise à jour n’a encore été publiée pour cet incident.',
            'back' => 'Retour à la page d’état',
        ],
        'maintenance' => [
            'title' => 'Annonces de maintenance',
            'active' => 'Maintenance en cours',
            'upcoming' => 'Maintenance à venir',
        ],
        'subscribe' => [
            'title' => 'S’abonner aux mises à jour',
            'description' => 'Recevez par e-mail les annonces d’incidents et de maintenance. L’abonnement commence avec le lien de confirmation de l’e-mail.',
            'email' => 'Adresse e-mail',
            'submit' => 'S’abonner',
            'trap' => 'Laissez ce champ vide',
            'feeds' => 'Flux',
        ],
        'subscription' => [
            'received' => [
                'title' => 'Vérifiez votre boîte de réception',
                'description' => 'Si l’adresse est valide, nous avons envoyé un lien de confirmation. L’abonnement commence lorsque vous ouvrez ce lien.',
            ],
            'confirm' => [
                'title' => 'Confirmer votre abonnement',
                'description' => 'Utilisez le bouton ci-dessous pour recevoir les notifications d’état.',
            ],
            'confirmed' => [
                'title' => 'Abonnement confirmé',
                'description' => 'Nous enverrons les annonces d’incidents et de maintenance à cette adresse.',
            ],
            'unavailable' => [
                'title' => 'Confirmation non aboutie',
                'description' => 'Cet abonnement ne peut pas être confirmé ; il a peut-être déjà été annulé. Vous pouvez vous réabonner depuis la page d’état.',
            ],
            'unsubscribe' => [
                'title' => 'Se désabonner',
                'description' => 'Utilisez le bouton ci-dessous pour ne plus recevoir de notifications d’état à cette adresse.',
            ],
            'unsubscribed' => [
                'title' => 'Vous êtes désabonné',
                'description' => 'Nous n’enverrons plus de notifications d’état à cette adresse. Si vous changez d’avis, vous pouvez vous réabonner depuis la page d’état.',
            ],
            'error' => [
                'title' => 'Abonnement non enregistré',
                'description' => 'Saisissez une adresse e-mail valide et réessayez.',
            ],
            'back' => 'Retour à la page d’état',
        ],
    ],
];
