<?php

/*
| Pages du parcours de commande : formulaire de paiement, lien de paiement et pages de résultat (surface publique sans connexion).
| Les libellés de champs, noms de validation et messages d’erreur se trouvent dans `billing_checkout.php`.
| Typographie française : espace insécable (U+00A0) avant : ; ? ! et à l’intérieur des guillemets.
*/

return [
    'page' => [
        'checkout' => [
            'title' => 'Paiement',
            'description' => 'Choisissez votre offre, saisissez vos informations de facturation et finalisez votre commande sur la page de paiement sécurisée.',
        ],
        'pay' => [
            'title' => 'Régler votre commande',
            'description' => 'Vérifiez le récapitulatif de votre commande, puis passez à la page de paiement sécurisée.',
        ],
    ],

    'sections' => [
        'plan' => 'Offre et période de facturation',
        'plan_description' => 'Choisissez l’offre, la période de facturation et la devise.',
        'invoice' => 'Informations de facturation',
        'invoice_description' => "Votre facture est établie à partir de ces informations\u{202F}; le lien de paiement et les informations de licence sont envoyés à votre adresse e-mail.",
        'coupon' => 'Code promo',
        'summary' => 'Récapitulatif de la commande',
        'order' => 'Détails de la commande',
    ],

    'fields' => [
        'modules' => 'Modules complémentaires',
        'invoice_type' => 'Type de facture',
    ],

    'kinds' => [
        'individual' => 'Particulier',
        'corporate' => 'Entreprise',
    ],

    'help' => [
        'text' => "Besoin d’aide\u{202F}? Écrivez-nous à",
        'email' => 'La facture et le lien de paiement sont envoyés à cette adresse.',
        'tax_id' => 'Votre numéro fiscal figure sur la facture. Pour les entreprises de l’UE, le numéro de TVA est vérifié.',
    ],

    'actions' => [
        'new_order' => 'Passer une nouvelle commande',
        'update_summary' => 'Actualiser le récapitulatif',
        'apply_coupon' => 'Appliquer le code promo',
        'continue_payment' => 'Passer au paiement',
        'pay' => 'Payer maintenant',
        'retry' => 'Réessayer le paiement',
        'open_portal' => 'Accéder à l’espace client',
        'download_invoice' => 'Télécharger la facture',
    ],

    'consent' => [
        'label' => 'J’ai lu et j’accepte les :terms et la :privacy.',
        'terms' => 'conditions de vente',
        'privacy' => 'politique de confidentialité',
        'plain' => 'J’ai lu et j’accepte les conditions de vente et la politique de confidentialité.',
    ],

    'security' => [
        'closed' => 'Le formulaire de paiement est fermé, car la vérification de sécurité est momentanément impossible. Veuillez réessayer plus tard.',
        'captcha_noscript' => 'JavaScript est nécessaire pour la vérification de sécurité.',
        'trap' => 'Laissez ce champ vide',
    ],

    'errors' => [
        'summary_title' => 'Veuillez corriger les informations suivantes.',
    ],

    'empty' => [
        'title' => 'Aucune offre disponible',
        'description' => 'Veuillez réessayer plus tard ou nous contacter.',
        'pricing' => 'Voir les tarifs',
        'contact' => 'Nous contacter',
    ],

    'summary' => [
        'subtotal' => 'Sous-total',
        'discount' => 'Remise',
        'discount_coupon' => 'Remise (:code)',
        'tax' => "TVA (:rate\u{00A0}%)",
        'total' => 'Montant total',
        'coupon_applied' => "Code promo appliqué\u{00A0}: :code",
        'empty' => 'Choisissez une offre, une période et une devise pour afficher le récapitulatif.',
        'secure_note' => "Le paiement s’effectue sur la page sécurisée du prestataire\u{202F}; vos données de carte ne sont jamais conservées chez nous.",
        'stale' => 'Le récapitulatif n’a pas pu être mis à jour. Les montants ci-dessous ne sont peut-être plus à jour ; actualisez le récapitulatif avant de passer au paiement.',
        'not_current' => 'Pas à jour',
    ],

    'order' => [
        'number' => 'Numéro de commande',
        'date' => 'Date de commande',
        'buyer' => 'Acheteur',
        'email' => 'E-mail',
    ],

    'pay' => [
        'valid_until' => 'Ce lien est valable jusqu’au :date.',
        'reasons' => [
            'paid' => 'Cette commande a déjà été payée.',
            'cancelled' => 'Cette commande a été annulée et ne peut pas être payée.',
            'expired' => 'Cette commande a expiré. Vous pouvez passer une nouvelle commande.',
        ],
    ],

    'result' => [
        'refreshing' => 'En attente du résultat. Cette page s’actualise d’elle-même toutes les quelques secondes.',
        'delayed' => "Le résultat prend plus de temps que prévu. Nous vous informerons par e-mail\u{202F}; vous pouvez fermer cette page.",
        'success' => [
            'title' => 'Paiement reçu',
            'badge' => 'Réussi',
            'description' => 'Votre commande est terminée. Votre facture et vos informations de licence figurent ci-dessous et dans votre e-mail.',
        ],
        'activating' => [
            'title' => 'Préparation de votre compte',
            'badge' => 'En cours',
            'description' => 'Votre paiement a été reçu. Votre licence et votre facture seront prêtes dans quelques secondes.',
        ],
        'processing' => [
            'title' => 'Confirmation du paiement',
            'badge' => 'En attente',
            'description' => 'Votre prestataire de paiement confirme la transaction. Veuillez garder cette page ouverte.',
        ],
        'failed' => [
            'title' => 'Paiement non abouti',
            'badge' => 'Échoué',
            'description' => 'Le paiement n’a pas pu être effectué. Vous pouvez réessayer avec la même commande ou utiliser un autre moyen de paiement.',
        ],
        'incomplete' => [
            'title' => 'Paiement incomplet',
            'badge' => 'Incomplet',
            'description' => "Vous avez quitté la page de paiement avant la fin. Votre commande est conservée\u{202F}; vous pouvez réessayer le paiement avec la même commande.",
        ],
        'abandoned' => [
            'title' => 'Paiement annulé',
            'badge' => 'Annulé',
            'description' => "Aucun paiement n’a été effectué. Votre commande est conservée\u{202F}; vous pouvez reprendre le paiement quand vous le souhaitez.",
        ],
        'expired' => [
            'title' => 'Commande expirée',
            'badge' => 'Expirée',
            'description' => 'Le délai de paiement de cette commande est dépassé. Vous pouvez passer une nouvelle commande pour continuer.',
        ],
        'cancelled' => [
            'title' => 'Commande annulée',
            'badge' => 'Annulée',
            'description' => 'Cette commande a été annulée. Vous pouvez passer une nouvelle commande si vous le souhaitez.',
        ],
        'review' => [
            'title' => 'Paiement en cours de vérification',
            'badge' => 'En vérification',
            'description' => 'Notre équipe vérifie le paiement. Nous vous communiquerons le résultat par e-mail.',
        ],
    ],

    'next' => [
        'title' => 'Étapes suivantes',
        'license_key' => 'Clé de licence',
        'license_key_note' => 'Cette clé n’est affichée qu’une seule fois. Veuillez la conserver dès maintenant dans un endroit sûr.',
        'license_emailed' => 'Votre clé de licence a été envoyée à :email.',
        'invoice' => 'Votre facture a été établie sous le numéro :number.',
        'invoice_pending' => 'Votre facture est en cours de préparation et sera envoyée à :email.',
        'portal' => 'Vous pouvez gérer vos factures, votre abonnement et vos licences dans l’espace client.',
    ],

    'link_invalid' => [
        'title' => 'Lien invalide',
        'description' => 'Ce lien de paiement est invalide ou a expiré.',
        'empty_title' => 'Ce lien ne peut pas être ouvert',
        'empty_description' => 'Par sécurité, les liens de paiement ont une durée limitée. Vous pouvez passer une nouvelle commande ou nous contacter.',
    ],
];
