<?php

/*
| Bildirim olayı varsayılan metinleri: etiket, konu, e-posta gövdesi (Markdown) ve kısa metin (panel bildirimi / SMS).
| Yer tutucular `{{ yol }}` biçimindedir; kullanılabilir değişkenler `App\Enums\Comms\NotificationEvent` kataloğundadır.
| Yardımcılar: `{{ date:yol }}`, `{{ datetime:yol }}`, `{{ money:yol }}`.
*/

return [

    'actions' => [
        'open' => 'Voir les détails',
        'set_password' => 'Définir mon mot de passe',
        'reset_password' => 'Réinitialiser mon mot de passe',
        'unlock' => 'Déverrouiller le compte',
        'update_payment' => 'Mettre à jour le moyen de paiement',
        'view_ticket' => 'Voir le ticket',
        'renew' => 'Renouveler la licence',
        'rate' => 'Évaluer l’assistance',
    ],

    'user' => [
        'invited' => [
            'label' => 'Invitation à l’administration',
            'subject' => 'Invitation au panneau d’administration de {{ brand.name }}',
            'body' => "Un compte avec le rôle « {{ role }} » a été créé pour vous sur le panneau d’administration de {{ brand.name }}. Définissez votre mot de passe pour commencer à l’utiliser.\n\nCe lien est valable {{ expires_hours }} heures et ne peut être utilisé qu’une seule fois. Si vous n’attendiez pas cette invitation, vous pouvez ignorer cet e-mail.",
        ],
        'password_reset_by_admin' => [
            'label' => 'Réinitialisation par un administrateur',
            'subject' => 'Lien de réinitialisation du mot de passe {{ brand.name }}',
            'body' => "Un administrateur a lancé la réinitialisation du mot de passe de votre compte. Définissez votre nouveau mot de passe à l’aide du lien ci-dessous.\n\nCe lien est valable {{ expires_minutes }} minutes et ne peut être utilisé qu’une seule fois. Si vous ne vous y attendiez pas, veuillez contacter votre administrateur.",
        ],
        'mfa_reset' => [
            'label' => 'MFA réinitialisée',
            'subject' => 'La MFA de votre compte {{ brand.name }} a été réinitialisée',
            'body' => "Un administrateur a réinitialisé l’authentification multifacteur (MFA) de votre compte. Il vous sera demandé de la configurer à nouveau lors de votre prochaine connexion.\n\nSi vous ne vous y attendiez pas, modifiez votre mot de passe et informez immédiatement votre administrateur.",
        ],
        'login_new_device' => [
            'label' => 'Connexion depuis un nouvel appareil',
            'subject' => 'Nouvelle connexion à votre compte {{ brand.name }}',
            'body' => "Votre compte vient d’être utilisé depuis un appareil ou un navigateur jusque-là inconnu.\n\nAdresse IP : {{ ip }} — Navigateur : {{ agent }}\n\nSi ce n’était pas vous, modifiez immédiatement votre mot de passe et informez votre administrateur.",
            'short' => 'Nouvelle connexion à votre compte depuis un nouvel appareil (adresse IP : {{ ip }}).',
        ],
        'login_alert' => [
            'label' => 'Alerte de connexions échouées',
            'subject' => 'Alerte de sécurité de {{ brand.name }}',
            'body' => 'De nombreuses tentatives de connexion ont échoué sur le compte « {{ target_name }} » ; il a été temporairement verrouillé.',
            'short' => 'De nombreuses tentatives de connexion ont échoué sur le compte « {{ target_name }} » ; il a été temporairement verrouillé.',
        ],
        'locked' => [
            'label' => 'Compte verrouillé',
            'subject' => 'Un compte a été verrouillé après des connexions échouées',
            'body' => 'Le compte « {{ target_name }} » a été temporairement verrouillé après de nombreuses tentatives de connexion échouées. Vous pouvez consulter les tentatives dans le journal des utilisateurs.',
            'short' => 'Le compte « {{ target_name }} » a été temporairement verrouillé après des connexions échouées.',
        ],
        'account_locked' => [
            'label' => 'Votre compte a été verrouillé',
            'subject' => 'Votre compte a été temporairement verrouillé',
            'body' => "Votre compte a été temporairement verrouillé en raison de nombreuses tentatives de connexion échouées. Si ces tentatives étaient les vôtres, vous pourrez réessayer à l’expiration du verrouillage ; si vous ne souhaitez pas attendre, déverrouillez le compte immédiatement avec le lien ci-dessous.\n\nCe lien est valable {{ unlock_minutes }} minutes. Si vous n’êtes pas à l’origine de ces tentatives, modifiez votre mot de passe après le déverrouillage et informez votre administrateur.",
        ],
        'email_changed' => [
            'label' => 'Adresse e-mail modifiée',
            'subject' => 'L’adresse e-mail de votre compte {{ brand.name }} a été modifiée',
            'body' => "L’adresse e-mail associée à votre compte a été modifiée. Ce message est envoyé à votre ancienne adresse à titre d’information.\n\nSi vous n’êtes pas à l’origine de cette modification, informez immédiatement votre administrateur.",
        ],
    ],

    'security' => [
        'sentinel_tamper' => [
            'label' => 'Altération du compte système',
            'subject' => 'Critique : altération du compte système protégé détectée',
            'body' => 'Une modification non autorisée ou une atteinte à l’intégrité a été détectée sur le compte système protégé. Consultez immédiatement le journal d’activité dans le panneau d’administration et vérifiez tous les identifiants d’accès.',
            'short' => 'Critique : altération du compte système protégé détectée. Consultez le journal d’activité sans attendre.',
        ],
    ],

    'license' => [
        'issued' => [
            'label' => 'Licence émise',
            'subject' => 'Votre licence est prête',
            'body' => "Une licence {{ plan.name }} a été émise pour {{ customer.name }}. Indice de la clé de licence : {{ license.hint }}. Votre licence est valable jusqu’au {{ date:license.expires_at }}.\n\nVous pouvez consulter les détails de la licence et les étapes d’installation dans votre compte.",
        ],
        'activated' => [
            'label' => 'Licence activée',
            'subject' => 'Votre licence a été activée',
            'body' => "La licence ({{ license.hint }}) de {{ customer.name }} a été activée sur {{ installation.domain }}.\n\nSi vous n’êtes pas à l’origine de cette action, veuillez nous contacter.",
        ],
        'expiring' => [
            'label' => 'Licence bientôt expirée',
            'subject' => 'Votre licence expire dans {{ days:license.days_left }}',
            'body' => "La licence {{ plan.name }} ({{ license.hint }}) de {{ customer.name }} expire le {{ date:license.expires_at }}, soit dans {{ days:license.days_left }}.\n\nRenouvelez la licence avant son expiration afin d’éviter toute interruption.",
            'short' => 'La licence ({{ license.hint }}) de {{ customer.name }} expire dans {{ days:license.days_left }}.',
        ],
        'expired' => [
            'label' => 'Licence expirée',
            'subject' => 'Votre licence a expiré',
            'body' => "La licence {{ plan.name }} ({{ license.hint }}) de {{ customer.name }} a expiré le {{ date:license.expires_at }}.\n\nRenouvelez la licence pour que le service continue sans interruption.",
            'short' => 'La licence ({{ license.hint }}) de {{ customer.name }} a expiré.',
        ],
        'suspended' => [
            'label' => 'Licence suspendue',
            'subject' => 'Votre licence a été suspendue',
            'body' => "La licence ({{ license.hint }}) de {{ customer.name }} a été suspendue. Motif : {{ reason }}\n\nVeuillez nous contacter afin de régler ce point.",
            'short' => 'La licence ({{ license.hint }}) de {{ customer.name }} a été suspendue : {{ reason }}',
        ],
        'revoked' => [
            'label' => 'Licence révoquée',
            'subject' => 'Votre licence a été révoquée',
            'body' => "La licence ({{ license.hint }}) de {{ customer.name }} a été révoquée. Motif : {{ reason }}\n\nSi vous pensez qu’il s’agit d’une erreur, veuillez nous contacter.",
            'short' => 'La licence ({{ license.hint }}) de {{ customer.name }} a été révoquée : {{ reason }}',
        ],
        'domain_conflict' => [
            'label' => 'Conflit de domaine de licence',
            'subject' => 'Conflit de domaine sur une licence',
            'body' => 'La licence ({{ license.hint }}) de {{ customer.name }} semble utilisée à plusieurs endroits ; domaine en conflit : {{ domain }}. Examinez les activations et restreignez la licence si nécessaire.',
            'short' => 'Conflit de domaine sur la licence ({{ license.hint }}) de {{ customer.name }} : {{ domain }}',
        ],
        'activation_limit_reached' => [
            'label' => 'Limite d’activations atteinte',
            'subject' => 'La limite d’activations de la licence est atteinte',
            'body' => 'La licence ({{ license.hint }}) de {{ customer.name }} a atteint les {{ limit }} activations autorisées. Pour l’utiliser sur un nouveau domaine, supprimez une activation existante ou faites évoluer votre licence.',
            'short' => 'La licence ({{ license.hint }}) de {{ customer.name }} a atteint sa limite d’activations ({{ limit }}).',
        ],
        'module_requested' => [
            'label' => 'Demande de module',
            'subject' => 'Nouvelle demande de module : {{ module.name }}',
            'body' => '{{ customer.name }} a demandé le module « {{ module.name }} » pour l’installation sur {{ installation.domain }}. Examinez la demande, puis approuvez-la ou refusez-la.',
            'short' => '{{ customer.name }} a demandé le module « {{ module.name }} » ({{ installation.domain }}).',
        ],
        'module_granted' => [
            'label' => 'Module ajouté à la licence',
            'subject' => 'Le module « {{ module.name }} » a été ajouté à votre licence',
            'body' => 'Le module « {{ module.name }} » a été ajouté à la licence ({{ license.hint }}) de {{ customer.name }}. Il sera activé automatiquement lors du prochain contrôle de licence de votre installation.',
        ],
        'check_failure_spike' => [
            'label' => 'Hausse des échecs de contrôle de licence',
            'subject' => 'Hausse des échecs de contrôle de licence',
            'body' => 'Au cours des {{ window_minutes }} dernières minutes, {{ failure_rate }} % des contrôles de licence ont échoué. Consultez le journal des contrôles et la clé de signature.',
            'short' => 'Hausse des échecs de contrôle de licence : {{ failure_rate }} % sur les {{ window_minutes }} dernières minutes.',
        ],
    ],

    'release' => [
        'published' => [
            'label' => 'Version publiée',
            'subject' => 'Nouvelle version disponible : {{ release.version }}',
            'body' => "La version {{ release.version }} (canal {{ release.channel }}) a été publiée.\n\n{{ release.notes }}\n\nVous pouvez lancer la mise à jour depuis la page de mise à jour de votre panneau d’administration.",
            'short' => 'La version {{ release.version }} (canal {{ release.channel }}) a été publiée.',
        ],
        'withdrawn' => [
            'label' => 'Version retirée',
            'subject' => 'La version {{ release.version }} a été retirée',
            'body' => "La version {{ release.version }} a été retirée. Motif : {{ reason }}\n\nSi vous ne l’avez pas encore installée, ne l’installez pas ; si c’est déjà fait, attendez la prochaine version corrective.",
            'short' => 'La version {{ release.version }} a été retirée : {{ reason }}',
        ],
    ],

    'signing_key' => [
        'check_failed' => [
            'label' => 'Échec du contrôle de la clé de signature',
            'subject' => 'Critique : échec du contrôle de la clé de signature',
            'body' => 'Le contrôle de la clé de signature ({{ key.fingerprint }}) a échoué : {{ reason }}. La signature des paquets de mise à jour et des réponses de licence peut être affectée ; examinez immédiatement la gestion des clés.',
            'short' => 'Critique : échec du contrôle de la clé de signature ({{ key.fingerprint }}) : {{ reason }}',
        ],
        'rotation_due' => [
            'label' => 'Rotation de la clé de signature à prévoir',
            'subject' => 'La clé de signature doit être renouvelée',
            'body' => 'La clé de signature ({{ key.fingerprint }}) est utilisée depuis {{ days:key_age_days }} ; sa rotation planifiée est donc à prévoir. Effectuez la rotation à temps pour éviter toute perturbation.',
            'short' => 'La clé de signature ({{ key.fingerprint }}) est utilisée depuis {{ days:key_age_days }} ; rotation à prévoir.',
        ],
    ],

    'payment' => [
        'succeeded' => [
            'label' => 'Paiement reçu',
            'subject' => 'Nous avons bien reçu votre paiement',
            'body' => "Votre paiement de {{ money:payment.amount }} a bien été reçu. Numéro de commande : {{ order.number }}, numéro de facture : {{ invoice.number }}.\n\nVous retrouverez votre facture et les détails du paiement dans votre compte. Merci.",
        ],
        'failed' => [
            'label' => 'Paiement échoué',
            'subject' => 'Votre paiement n’a pas pu être finalisé',
            'body' => "Le paiement de {{ money:payment.amount }} pour {{ customer.name }} n’a pas pu être finalisé. Motif : {{ reason }}\n\nVeuillez vérifier le moyen de paiement et réessayer.",
            'short' => 'Le paiement de {{ money:payment.amount }} pour {{ customer.name }} a échoué : {{ reason }}',
        ],
        'refunded' => [
            'label' => 'Paiement remboursé',
            'subject' => 'Votre paiement a été remboursé',
            'body' => "Le paiement de {{ money:payment.amount }} relatif à la facture {{ invoice.number }} de {{ customer.name }} a été remboursé.\n\nSelon votre banque, le remboursement peut prendre quelques jours ouvrés pour apparaître sur votre compte.",
            'short' => '{{ money:payment.amount }} relatifs à la facture {{ invoice.number }} ont été remboursés ({{ customer.name }}).',
        ],
        'webhook_invalid' => [
            'label' => 'Notification de paiement invalide',
            'subject' => 'Notification mal signée du prestataire de paiement',
            'body' => 'La signature d’une notification de paiement de {{ provider }} n’a pas pu être vérifiée et la requête a été rejetée. Il peut s’agir d’une tentative d’attaque ou d’une clé de webhook mal configurée ; vérifiez les paramètres de paiement.',
            'short' => 'La signature d’une notification de {{ provider }} n’a pas pu être vérifiée ; elle a été rejetée.',
        ],
        'mismatch' => [
            'label' => 'Écart de montant de paiement',
            'subject' => 'Critique : le montant ou la devise du paiement ne correspond pas',
            'body' => 'Le paiement de {{ provider }} ne correspond pas à la commande {{ order.number }}. Attendu : {{ expected_amount }}, reçu : {{ received_amount }}. La commande n’a pas été finalisée automatiquement ; examinez le paiement manuellement.',
            'short' => 'Critique : écart de montant sur la commande {{ order.number }} (attendu {{ expected_amount }}, reçu {{ received_amount }}).',
        ],
        'ledger_drift' => [
            'label' => 'Écart de solde du grand livre',
            'subject' => 'Critique : le solde du grand livre du client ne correspond pas aux documents',
            'body' => 'Le solde en {{ currency }} du grand livre de {{ customer.name }} ne correspond pas à la créance calculée à partir des documents. Attendu : {{ expected_amount }}, dans le grand livre : {{ actual_amount }}, écart : {{ drift }}. Aucune correction automatique n’a été effectuée ; examinez les écritures et les documents concernés.',
            'short' => 'Critique : écart du grand livre pour {{ customer.name }} (attendu {{ expected_amount }}, dans le grand livre {{ actual_amount }}, écart {{ drift }}).',
        ],
    ],

    'subscription' => [
        'renewal_upcoming' => [
            'label' => 'Renouvellement à venir',
            'subject' => 'Votre abonnement sera bientôt renouvelé',
            'body' => "L’abonnement {{ plan.name }} de {{ customer.name }} sera renouvelé le {{ date:subscription.renews_at }} pour {{ money:payment.amount }}.\n\nAssurez-vous que votre moyen de paiement est à jour ; vous pouvez gérer l’abonnement dans votre compte.",
        ],
        'trial_ending' => [
            'label' => 'Fin de période d’essai',
            'subject' => 'Votre période d’essai se termine bientôt',
            'body' => "La période d’essai de {{ plan.name }} pour {{ customer.name }} se termine le {{ date:subscription.trial_ends_at }}. À son terme, l’abonnement n’est pas renouvelé automatiquement et votre accès au service est fermé.\n\nPour continuer sans interruption, souscrivez à une offre depuis votre compte avant la date de fin.",
        ],
        'renewal_failed' => [
            'label' => 'Renouvellement échoué',
            'subject' => 'Votre abonnement n’a pas pu être renouvelé',
            'body' => "L’abonnement {{ plan.name }} de {{ customer.name }} n’a pas pu être renouvelé ; le paiement de {{ money:payment.amount }} n’a pas été encaissé. Motif : {{ reason }}\n\nMettez à jour le moyen de paiement afin d’éviter une interruption du service.",
            'short' => 'L’abonnement {{ plan.name }} de {{ customer.name }} n’a pas pu être renouvelé : {{ reason }}',
        ],
        'renewed' => [
            'label' => 'Abonnement renouvelé',
            'subject' => 'Votre abonnement a été renouvelé',
            'body' => 'L’abonnement {{ plan.name }} de {{ customer.name }} a été renouvelé et {{ money:payment.amount }} ont été prélevés. La prochaine date de renouvellement est le {{ date:subscription.renews_at }}.',
        ],
        'cancelled' => [
            'label' => 'Abonnement résilié',
            'subject' => 'Votre abonnement a été résilié',
            'body' => "L’abonnement {{ plan.name }} de {{ customer.name }} a été résilié et prendra fin le {{ date:subscription.ends_at }}.\n\nSi vous changez d’avis, vous pouvez relancer l’abonnement avant la date de fin.",
            'short' => 'L’abonnement {{ plan.name }} de {{ customer.name }} a été résilié ; il prend fin le {{ date:subscription.ends_at }}.',
        ],
    ],

    'billing' => [
        'invoice_issued' => [
            'label' => 'Facture émise',
            'subject' => 'Votre facture {{ invoice.number }} est disponible',
            'body' => "La facture {{ invoice.number }} a été émise au nom de {{ customer.name }}. Montant : {{ money:invoice.total }}, date d’échéance : {{ date:invoice.due_at }}.\n\nVous pouvez consulter et télécharger la facture dans votre compte.",
        ],
        'invoice_overdue' => [
            'label' => 'Facture en retard',
            'subject' => 'La facture {{ invoice.number }} est en retard',
            'body' => "La facture {{ invoice.number }} ({{ money:invoice.total }}) émise au nom de {{ customer.name }} était due le {{ date:invoice.due_at }} et le paiement n’a pas encore été reçu.\n\nVeuillez régler le montant dès que possible afin d’éviter toute perturbation du service.",
            'short' => 'La facture {{ invoice.number }} est en retard ({{ customer.name }}, {{ money:invoice.total }}).',
        ],
    ],

    'support' => [
        'ticket_received' => [
            'label' => 'Demande reçue',
            'subject' => 'Nous avons bien reçu votre demande d’assistance (#{{ ticket.number }})',
            'body' => "Nous avons bien reçu votre demande d’assistance « {{ ticket.subject }} ». Votre numéro de ticket est le {{ ticket.number }}.\n\nNotre équipe reviendra vers vous rapidement. Vous pouvez répondre à cet e-mail pour compléter votre demande.",
        ],
        'ticket_lookup' => [
            'label' => 'Lien vers les demandes d’assistance',
            'subject' => 'Votre lien vers vos demandes d’assistance',
            'body' => "Utilisez le lien ci-dessous pour consulter vos demandes d’assistance. Ce lien est valable pour une durée limitée et n’a été envoyé qu’à votre adresse.\n\nSi vous n’êtes pas à l’origine de cette demande, vous pouvez ignorer cet e-mail.",
        ],
        'ticket_created' => [
            'label' => 'Nouveau ticket d’assistance',
            'subject' => 'Nouveau ticket d’assistance : #{{ ticket.number }}',
            'short' => '{{ customer.name }} a ouvert un nouveau ticket : #{{ ticket.number }} — {{ ticket.subject }}',
        ],
        'ticket_assigned' => [
            'label' => 'Ticket attribué',
            'subject' => 'Un ticket d’assistance vous a été attribué : #{{ ticket.number }}',
            'body' => 'Le ticket #{{ ticket.number }} « {{ ticket.subject }} » vous a été attribué par {{ assigned_by }}.',
            'short' => 'Le ticket #{{ ticket.number }} vous a été attribué ({{ assigned_by }}).',
        ],
        'ticket_replied_staff' => [
            'label' => 'Réponse au ticket',
            'subject' => 'Votre demande d’assistance a reçu une réponse (#{{ ticket.number }})',
            'body' => "{{ agent.name }} a répondu à votre demande « {{ ticket.subject }} » :\n\n> {{ reply.excerpt }}\n\nUtilisez le lien ci-dessous pour consulter la réponse complète et répondre, ou répondez simplement à cet e-mail.",
        ],
        'ticket_replied_customer' => [
            'label' => 'Réponse du client',
            'subject' => 'Réponse du client sur le ticket #{{ ticket.number }}',
            'short' => '{{ customer.name }} a répondu au ticket #{{ ticket.number }} : {{ ticket.subject }}',
        ],
        'ticket_sla_warning' => [
            'label' => 'Alerte SLA',
            'subject' => 'L’échéance SLA approche : #{{ ticket.number }}',
            'body' => 'L’objectif SLA du ticket #{{ ticket.number }} « {{ ticket.subject }} » arrive à échéance le {{ datetime:sla.due_at }}. Traitez-le en priorité pour éviter un dépassement.',
            'short' => 'L’objectif SLA du ticket #{{ ticket.number }} arrive à échéance le {{ datetime:sla.due_at }}.',
        ],
        'ticket_sla_breached' => [
            'label' => 'SLA dépassé',
            'subject' => 'Critique : SLA dépassé : #{{ ticket.number }}',
            'body' => 'L’objectif SLA ({{ datetime:sla.due_at }}) du ticket #{{ ticket.number }} « {{ ticket.subject }} » a été dépassé. Traitez le ticket immédiatement et escaladez si nécessaire.',
            'short' => 'Critique : l’objectif SLA ({{ datetime:sla.due_at }}) du ticket #{{ ticket.number }} a été dépassé.',
        ],
        'ticket_resolved' => [
            'label' => 'Ticket résolu',
            'subject' => 'Votre demande d’assistance a été résolue (#{{ ticket.number }})',
            'body' => "Votre demande « {{ ticket.subject }} » a été marquée comme résolue.\n\nSi le problème persiste, vous pouvez la rouvrir en répondant au ticket.",
        ],
        'csat_request' => [
            'label' => 'Enquête de satisfaction',
            'subject' => 'Que pensez-vous de l’assistance reçue ?',
            'body' => 'Votre demande #{{ ticket.number }} « {{ ticket.subject }} » a été résolue. Évaluer le service ne prend que quelques secondes, et vos retours nous aident à améliorer notre assistance.',
        ],
    ],

    'monitoring' => [
        'installation_down' => [
            'label' => 'Installation hors service',
            'subject' => 'Installation injoignable : {{ installation.name }}',
            'body' => "L’installation {{ installation.name }} ({{ installation.domain }}) est injoignable depuis le {{ datetime:since }}. Motif : {{ reason }}\n\nConsultez l’état de l’installation et les derniers résultats de contrôle sur la page de surveillance.",
            'short' => 'Critique : {{ installation.name }} ({{ installation.domain }}) est injoignable depuis le {{ datetime:since }} : {{ reason }}',
        ],
        'installation_degraded' => [
            'label' => 'Installation dégradée',
            'subject' => 'Performances de l’installation dégradées : {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) répond lentement : {{ reason }}',
        ],
        'installation_stale' => [
            'label' => 'Installation silencieuse',
            'subject' => 'Aucun signal de l’installation : {{ installation.name }}',
            'short' => 'Aucun signal n’a été reçu de {{ installation.name }} ({{ installation.domain }}) depuis le {{ datetime:last_seen_at }}.',
        ],
        'installation_flapping' => [
            'label' => 'Installation instable',
            'subject' => 'L’état de l’installation oscille : {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) a changé d’état {{ transitions }} fois en peu de temps.',
        ],
        'installation_recovered' => [
            'label' => 'Installation rétablie',
            'subject' => 'L’installation est de nouveau joignable : {{ installation.name }}',
            'body' => 'L’installation {{ installation.name }} ({{ installation.domain }}) est de nouveau joignable. Durée d’indisponibilité : {{ duration }}.',
            'short' => '{{ installation.name }} est de nouveau joignable (indisponibilité : {{ duration }}).',
        ],
        'incident_opened' => [
            'label' => 'Incident ouvert',
            'subject' => 'Incident de service : {{ incident.title }}',
            'body' => "Un incident de service a été ouvert : {{ incident.title }}\n\n{{ incident.summary }}\n\nVous pouvez suivre son évolution sur la page d’état et dans le panneau de surveillance.",
            'short' => 'Incident ouvert : {{ incident.title }}',
        ],
        'incident_resolved' => [
            'label' => 'Incident résolu',
            'subject' => 'Incident de service résolu : {{ incident.title }}',
            'body' => "L’incident de service suivant a été résolu : {{ incident.title }}\n\n{{ incident.summary }}\n\nNous vous prions de nous excuser pour la gêne occasionnée.",
            'short' => 'Incident résolu : {{ incident.title }}',
        ],
    ],

    'seo' => [
        'security_txt_expiring' => [
            'label' => 'security.txt bientôt expiré',
            'subject' => 'Le fichier security.txt arrive à expiration',
            'body' => 'Le fichier security.txt expire le {{ date:expires_at }}, soit dans {{ days:days_left }}. Renouvelez-le afin que les chercheurs en sécurité disposent toujours de coordonnées à jour.',
            'short' => 'Le fichier security.txt expire dans {{ days:days_left }} ({{ date:expires_at }}).',
        ],
        'audit_regression' => [
            'label' => 'Régression de l’audit SEO',
            'subject' => 'Une régression a été détectée dans l’audit SEO',
            'short' => 'Le dernier audit SEO a révélé {{ issue_count }} nouveaux problèmes.',
        ],
    ],

    'pwa' => [
        'health_degraded' => [
            'label' => 'Santé de la PWA dégradée',
            'subject' => 'Le contrôle de santé de l’application (PWA) signale des problèmes',
            'short' => 'Le rapport de santé de la PWA contient {{ issue_count }} problèmes.',
        ],
    ],

    'system' => [
        'digest_daily' => [
            'label' => 'Récapitulatif quotidien',
            'subject' => 'Votre récapitulatif quotidien : {{ digest.count }} notifications',
            'body' => "Vous avez reçu {{ digest.count }} notifications à faible priorité au cours des 24 dernières heures :\n\n{{ digest.items }}\n\nVous pouvez désactiver ce récapitulatif sur la page « Mes préférences de notification ».",
        ],
        'queue_failures_high' => [
            'label' => 'Nombreux échecs de file d’attente',
            'subject' => 'Le nombre de tâches en échec a dépassé le seuil',
            'body' => 'Le nombre de tâches de file d’attente en échec a atteint {{ failed_count }} (seuil : {{ threshold }}). Examinez les tâches en échec ; relancez-les ou corrigez la cause si nécessaire.',
            'short' => 'Tâches en échec : {{ failed_count }} (seuil : {{ threshold }}).',
        ],
        'mail_failover_activated' => [
            'label' => 'Bascule e-mail activée',
            'subject' => 'L’envoi des e-mails a basculé vers le pilote de secours',
            'body' => 'Le pilote d’e-mail principal ({{ from_driver }}) ne répondant pas, l’envoi a été transféré au pilote de secours ({{ to_driver }}). Vérifiez les paramètres du pilote principal et l’état du fournisseur.',
            'short' => 'L’envoi des e-mails a basculé de {{ from_driver }} vers {{ to_driver }}.',
        ],
        'mail_bounce_rate_high' => [
            'label' => 'Taux de rebond e-mail élevé',
            'subject' => 'Le taux de rebond des e-mails a dépassé le seuil',
            'body' => 'Le taux d’e-mails définitivement rejetés a atteint {{ bounce_rate }} % (seuil : {{ threshold }} %). Pour protéger la réputation du domaine expéditeur, vérifiez la liste des destinataires et les enregistrements DNS (SPF, DKIM, DMARC).',
            'short' => 'Taux de rebond des e-mails : {{ bounce_rate }} % (seuil : {{ threshold }} %).',
        ],
        'sms_balance_low' => [
            'label' => 'Solde SMS faible',
            'subject' => 'Le solde du fournisseur SMS est passé sous le seuil',
            'body' => 'Le solde du fournisseur SMS est tombé à {{ balance }} (seuil : {{ threshold }}). Une fois le solde épuisé, les notifications SMS ne pourront plus être envoyées ; rechargez le solde.',
            'short' => 'Solde SMS faible : {{ balance }} (seuil : {{ threshold }}).',
        ],
        'sms_failure_spike' => [
            'label' => 'Hausse des échecs SMS',
            'subject' => 'Hausse des échecs d’envoi de SMS',
            'body' => 'Le taux d’échec des SMS sur les derniers envois est monté à {{ failure_rate }} %. Vérifiez les identifiants du fournisseur, le solde et l’approbation de l’identifiant d’expéditeur.',
            'short' => 'Le taux d’échec des SMS est monté à {{ failure_rate }} %.',
        ],
        'scheduler_stalled' => [
            'label' => 'Planificateur arrêté',
            'subject' => 'Critique : les tâches planifiées ne s’exécutent pas',
            'body' => 'Le dernier signal du planificateur a été reçu le {{ datetime:last_seen_at }}. Les tâches planifiées (mise à jour des taux, contrôle des licences, sauvegardes) ne s’exécutent peut-être plus ; vérifiez l’entrée cron sur le serveur.',
            'short' => 'Critique : le planificateur est arrêté ; dernier signal le {{ datetime:last_seen_at }}.',
        ],
        'backup_failed' => [
            'label' => 'Sauvegarde échouée',
            'subject' => 'Échec de la sauvegarde : {{ backup.name }}',
            'body' => "La sauvegarde « {{ backup.name }} » n’a pas pu être menée à terme. Motif : {{ reason }}\n\nSans sauvegarde fiable, il existe un risque de perte de données ; corrigez le problème et relancez la sauvegarde manuellement.",
            'short' => 'Échec de la sauvegarde : {{ backup.name }} — {{ reason }}',
        ],
        'health_check_failed' => [
            'label' => 'Contrôle de santé échoué',
            'subject' => 'Échec du contrôle de santé du système : {{ check.name }}',
            'body' => "Le contrôle de santé « {{ check.name }} » a échoué : {{ reason }}\n\nConsultez les détails sur la page de santé du système.",
            'short' => 'Contrôle de santé échoué : {{ check.name }} — {{ reason }}',
        ],
        'disk_space_low' => [
            'label' => 'Espace disque faible',
            'subject' => 'L’espace disque du serveur diminue',
            'body' => 'L’utilisation du disque a atteint {{ usage_percent }} % (seuil : {{ threshold }} %). Si le disque se remplit, les sauvegardes, les envois de fichiers et les écritures en base peuvent s’arrêter ; nettoyez les anciennes sauvegardes et les journaux.',
            'short' => 'Utilisation du disque : {{ usage_percent }} % (seuil : {{ threshold }} %).',
        ],
    ],

    'webhook' => [
        'endpoint_disabled' => [
            'label' => 'Point de terminaison webhook désactivé',
            'subject' => 'Point de terminaison webhook désactivé : {{ endpoint.name }}',
            'body' => "Le point de terminaison webhook « {{ endpoint.name }} » a été désactivé. Motif : {{ reason }}\n\nCorrigez le point de terminaison et réactivez-le depuis la page des webhooks.",
            'short' => 'Le point de terminaison webhook « {{ endpoint.name }} » a été désactivé : {{ reason }}',
        ],
    ],

    'api' => [
        'token_expiring' => [
            'label' => 'Jeton d’API bientôt expiré',
            'subject' => 'Votre jeton d’API arrive à expiration : {{ token.name }}',
            'body' => 'Le jeton d’API « {{ token.name }} » expire le {{ date:token.expires_at }}, soit dans {{ days:days_left }}. Créez un nouveau jeton afin que les intégrations qui utilisent celui-ci ne soient pas interrompues.',
            'short' => 'Le jeton d’API « {{ token.name }} » expire dans {{ days:days_left }}.',
        ],
        'token_abuse_suspected' => [
            'label' => 'Usage abusif d’un jeton d’API',
            'subject' => 'Utilisation suspecte d’un jeton d’API : {{ token.name }}',
            'body' => '{{ attempts }} requêtes consécutives rejetées ou limitées ont été émises avec le jeton « {{ token.name }} » depuis {{ ip }}. Le jeton est peut-être compromis ; révoquez-le si nécessaire.',
            'short' => 'Utilisation suspecte du jeton « {{ token.name }} » : {{ attempts }} requêtes rejetées depuis {{ ip }}.',
        ],
    ],

];
