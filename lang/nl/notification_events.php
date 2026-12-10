<?php

/*
| Bildirim olayı varsayılan metinleri: etiket, konu, e-posta gövdesi (Markdown) ve kısa metin (panel bildirimi / SMS).
| Yer tutucular `{{ yol }}` biçimindedir; kullanılabilir değişkenler `App\Enums\Comms\NotificationEvent` kataloğundadır.
| Yardımcılar: `{{ date:yol }}`, `{{ datetime:yol }}`, `{{ money:yol }}`.
*/

return [

    'actions' => [
        'open' => 'Details bekijken',
        'set_password' => 'Mijn wachtwoord instellen',
        'reset_password' => 'Mijn wachtwoord herstellen',
        'unlock' => 'Account ontgrendelen',
        'update_payment' => 'Betaalmethode bijwerken',
        'view_ticket' => 'Ticket bekijken',
        'renew' => 'Licentie verlengen',
        'rate' => 'Support beoordelen',
    ],

    'user' => [
        'invited' => [
            'label' => 'Uitnodiging voor beheer',
            'subject' => 'Uitnodiging voor het beheerpaneel van {{ brand.name }}',
            'body' => "Er is voor u een account met de rol {{ role }} aangemaakt in het beheerpaneel van {{ brand.name }}. Stel uw wachtwoord in om het te gebruiken.\n\nDeze link is {{ expires_hours }} uur geldig en kan maar één keer worden gebruikt. Als u deze uitnodiging niet verwachtte, kunt u deze e-mail negeren.",
        ],
        'password_reset_by_admin' => [
            'label' => 'Wachtwoordherstel door beheerder',
            'subject' => 'Link voor wachtwoordherstel van {{ brand.name }}',
            'body' => "Een beheerder heeft het herstellen van het wachtwoord van uw account gestart. Stel uw nieuwe wachtwoord in via de onderstaande link.\n\nDeze link is {{ expires_minutes }} minuten geldig en kan maar één keer worden gebruikt. Als u dit niet verwachtte, neem dan contact op met uw beheerder.",
        ],
        'mfa_reset' => [
            'label' => 'MFA opnieuw ingesteld',
            'subject' => 'De MFA van uw {{ brand.name }}-account is opnieuw ingesteld',
            'body' => "Een beheerder heeft de meerstapsverificatie (MFA) van uw account opnieuw ingesteld. Bij uw volgende aanmelding wordt u gevraagd MFA opnieuw in te stellen.\n\nAls u dit niet verwachtte, wijzig dan uw wachtwoord en informeer direct uw beheerder.",
        ],
        'login_new_device' => [
            'label' => 'Aanmelding vanaf nieuw apparaat',
            'subject' => 'Nieuwe aanmelding bij uw {{ brand.name }}-account',
            'body' => "Uw account is zojuist gebruikt vanaf een apparaat of browser die eerder niet bekend was.\n\nIP-adres: {{ ip }} — Browser: {{ agent }}\n\nAls u dit niet was, wijzig dan onmiddellijk uw wachtwoord en informeer uw beheerder.",
            'short' => 'Nieuwe aanmelding bij uw account vanaf een nieuw apparaat (IP-adres: {{ ip }}).',
        ],
        'login_alert' => [
            'label' => 'Waarschuwing mislukte aanmeldingen',
            'subject' => 'Beveiligingsmelding van {{ brand.name }}',
            'body' => 'Er zijn veel mislukte aanmeldpogingen gedaan op het account “{{ target_name }}”; het is tijdelijk geblokkeerd.',
            'short' => 'Veel mislukte aanmeldpogingen op het account “{{ target_name }}”; het is tijdelijk geblokkeerd.',
        ],
        'locked' => [
            'label' => 'Account geblokkeerd',
            'subject' => 'Een account is geblokkeerd na mislukte aanmeldingen',
            'body' => 'Het account “{{ target_name }}” is tijdelijk geblokkeerd na veel mislukte aanmeldpogingen. U kunt de pogingen terugvinden in het gebruikerslogboek.',
            'short' => 'Het account “{{ target_name }}” is tijdelijk geblokkeerd na mislukte aanmeldingen.',
        ],
        'account_locked' => [
            'label' => 'Uw account is geblokkeerd',
            'subject' => 'Uw account is tijdelijk geblokkeerd',
            'body' => "Uw account is tijdelijk geblokkeerd vanwege veel mislukte aanmeldpogingen. Als u deze pogingen zelf deed, kunt u het opnieuw proberen zodra de blokkade verloopt; wilt u niet wachten, ontgrendel het account dan direct via de onderstaande link.\n\nDeze link is {{ unlock_minutes }} minuten geldig. Als u deze pogingen niet zelf deed, wijzig dan na het ontgrendelen uw wachtwoord en informeer uw beheerder.",
        ],
        'email_changed' => [
            'label' => 'E-mailadres gewijzigd',
            'subject' => 'Het e-mailadres van uw {{ brand.name }}-account is gewijzigd',
            'body' => "Het e-mailadres dat aan uw account is gekoppeld, is gewijzigd. Dit bericht wordt ter informatie naar uw vorige adres gestuurd.\n\nAls u deze wijziging niet zelf hebt doorgevoerd, informeer dan onmiddellijk uw beheerder.",
        ],
    ],

    'security' => [
        'sentinel_tamper' => [
            'label' => 'Manipulatie van systeemaccount',
            'subject' => 'Kritiek: manipulatie van het beschermde systeemaccount gedetecteerd',
            'body' => 'Er is een ongeautoriseerde wijziging of een integriteitsschending vastgesteld op het beschermde systeemaccount. Controleer onmiddellijk het activiteitenlogboek in het beheerpaneel en verifieer alle toegangsgegevens.',
            'short' => 'Kritiek: manipulatie van het beschermde systeemaccount gedetecteerd. Controleer nu het activiteitenlogboek.',
        ],
    ],

    'license' => [
        'issued' => [
            'label' => 'Licentie uitgegeven',
            'subject' => 'Uw licentie is gereed',
            'body' => "Voor {{ customer.name }} is een {{ plan.name }}-licentie uitgegeven. Hint van de licentiesleutel: {{ license.hint }}. Uw licentie is geldig tot {{ date:license.expires_at }}.\n\nDe licentiegegevens en de installatiestappen vindt u in uw account.",
        ],
        'activated' => [
            'label' => 'Licentie geactiveerd',
            'subject' => 'Uw licentie is geactiveerd',
            'body' => "De licentie ({{ license.hint }}) van {{ customer.name }} is geactiveerd op {{ installation.domain }}.\n\nAls u dit niet zelf hebt gedaan, neem dan contact met ons op.",
        ],
        'expiring' => [
            'label' => 'Licentie loopt af',
            'subject' => 'Uw licentie verloopt over {{ days:license.days_left }}',
            'body' => "De {{ plan.name }}-licentie ({{ license.hint }}) van {{ customer.name }} verloopt op {{ date:license.expires_at }}, dus over {{ days:license.days_left }}.\n\nVerlengt u de licentie vóór het verlopen, dan voorkomt u onderbrekingen.",
            'short' => 'De licentie ({{ license.hint }}) van {{ customer.name }} verloopt over {{ days:license.days_left }}.',
        ],
        'expired' => [
            'label' => 'Licentie verlopen',
            'subject' => 'Uw licentie is verlopen',
            'body' => "De {{ plan.name }}-licentie ({{ license.hint }}) van {{ customer.name }} is op {{ date:license.expires_at }} verlopen.\n\nVerleng de licentie om de dienst zonder onderbreking te blijven gebruiken.",
            'short' => 'De licentie ({{ license.hint }}) van {{ customer.name }} is verlopen.',
        ],
        'suspended' => [
            'label' => 'Licentie opgeschort',
            'subject' => 'Uw licentie is opgeschort',
            'body' => "De licentie ({{ license.hint }}) van {{ customer.name }} is opgeschort. Reden: {{ reason }}\n\nNeem contact met ons op, zodat we dit kunnen oplossen.",
            'short' => 'De licentie ({{ license.hint }}) van {{ customer.name }} is opgeschort: {{ reason }}',
        ],
        'revoked' => [
            'label' => 'Licentie ingetrokken',
            'subject' => 'Uw licentie is ingetrokken',
            'body' => "De licentie ({{ license.hint }}) van {{ customer.name }} is ingetrokken. Reden: {{ reason }}\n\nDenkt u dat dit een vergissing is, neem dan contact met ons op.",
            'short' => 'De licentie ({{ license.hint }}) van {{ customer.name }} is ingetrokken: {{ reason }}',
        ],
        'domain_conflict' => [
            'label' => 'Domeinconflict bij licentie',
            'subject' => 'Domeinconflict bij een licentie',
            'body' => 'De licentie ({{ license.hint }}) van {{ customer.name }} lijkt op meer dan één plek te worden gebruikt; conflicterend domein: {{ domain }}. Controleer de activeringen en beperk de licentie indien nodig.',
            'short' => 'Domeinconflict bij de licentie ({{ license.hint }}) van {{ customer.name }}: {{ domain }}',
        ],
        'activation_limit_reached' => [
            'label' => 'Activeringslimiet bereikt',
            'subject' => 'De activeringslimiet van de licentie is bereikt',
            'body' => 'De licentie ({{ license.hint }}) van {{ customer.name }} heeft alle {{ limit }} toegestane activeringen bereikt. Om haar op een nieuw domein te gebruiken, verwijdert u een bestaande activering of upgradet u uw licentie.',
            'short' => 'De licentie ({{ license.hint }}) van {{ customer.name }} heeft de activeringslimiet ({{ limit }}) bereikt.',
        ],
        'module_requested' => [
            'label' => 'Moduleaanvraag',
            'subject' => 'Nieuwe moduleaanvraag: {{ module.name }}',
            'body' => '{{ customer.name }} heeft de module “{{ module.name }}” aangevraagd voor de installatie op {{ installation.domain }}. Beoordeel de aanvraag en keur haar goed of wijs haar af.',
            'short' => '{{ customer.name }} heeft de module “{{ module.name }}” aangevraagd ({{ installation.domain }}).',
        ],
        'module_granted' => [
            'label' => 'Module vrijgegeven',
            'subject' => 'De module “{{ module.name }}” is aan uw licentie toegevoegd',
            'body' => 'De module “{{ module.name }}” is toegevoegd aan de licentie ({{ license.hint }}) van {{ customer.name }}. De module wordt bij de eerstvolgende licentiecontrole van uw installatie automatisch ingeschakeld.',
        ],
        'check_failure_spike' => [
            'label' => 'Piek in mislukte licentiecontroles',
            'subject' => 'Piek in mislukte licentiecontroles',
            'body' => 'In de afgelopen {{ window_minutes }} minuten is {{ failure_rate }}% van de licentiecontroles mislukt. Controleer het licentiecontrolelogboek en de ondertekeningssleutel.',
            'short' => 'Mislukte licentiecontroles nemen toe: {{ failure_rate }}% in de afgelopen {{ window_minutes }} minuten.',
        ],
    ],

    'release' => [
        'published' => [
            'label' => 'Versie gepubliceerd',
            'subject' => 'Nieuwe versie beschikbaar: {{ release.version }}',
            'body' => "Versie {{ release.version }} (kanaal {{ release.channel }}) is uitgebracht.\n\n{{ release.notes }}\n\nU kunt de update starten vanaf de updatepagina in uw beheerpaneel.",
            'short' => 'Versie {{ release.version }} (kanaal {{ release.channel }}) is uitgebracht.',
        ],
        'withdrawn' => [
            'label' => 'Versie ingetrokken',
            'subject' => 'Versie {{ release.version }} is ingetrokken',
            'body' => "Versie {{ release.version }} is ingetrokken. Reden: {{ reason }}\n\nHebt u haar nog niet geïnstalleerd, installeer haar dan niet; hebt u dat wel gedaan, wacht dan op de volgende herstelversie.",
            'short' => 'Versie {{ release.version }} is ingetrokken: {{ reason }}',
        ],
    ],

    'signing_key' => [
        'check_failed' => [
            'label' => 'Controle van ondertekeningssleutel mislukt',
            'subject' => 'Kritiek: controle van de ondertekeningssleutel mislukt',
            'body' => 'De controle van de ondertekeningssleutel ({{ key.fingerprint }}) is mislukt: {{ reason }}. De ondertekening van updatepakketten en licentieantwoorden kan worden beïnvloed; controleer direct het sleutelbeheer.',
            'short' => 'Kritiek: controle van ondertekeningssleutel ({{ key.fingerprint }}) mislukt: {{ reason }}',
        ],
        'rotation_due' => [
            'label' => 'Rotatie van ondertekeningssleutel nodig',
            'subject' => 'De ondertekeningssleutel moet worden vernieuwd',
            'body' => 'De ondertekeningssleutel ({{ key.fingerprint }}) is al {{ days:key_age_days }} in gebruik, dus de geplande rotatie is aan de beurt. Vernieuw de sleutel op tijd om verstoringen te voorkomen.',
            'short' => 'De ondertekeningssleutel ({{ key.fingerprint }}) is al {{ days:key_age_days }} in gebruik; rotatie nodig.',
        ],
    ],

    'payment' => [
        'succeeded' => [
            'label' => 'Betaling ontvangen',
            'subject' => 'Wij hebben uw betaling ontvangen',
            'body' => "Uw betaling van {{ money:payment.amount }} is succesvol ontvangen. Bestelnummer: {{ order.number }}, factuurnummer: {{ invoice.number }}.\n\nUw factuur en de betalingsgegevens vindt u in uw account. Hartelijk dank.",
        ],
        'failed' => [
            'label' => 'Betaling mislukt',
            'subject' => 'Uw betaling kon niet worden voltooid',
            'body' => "De betaling van {{ money:payment.amount }} voor {{ customer.name }} kon niet worden voltooid. Reden: {{ reason }}\n\nControleer de betaalmethode en probeer het opnieuw.",
            'short' => 'Betaling van {{ money:payment.amount }} voor {{ customer.name }} mislukt: {{ reason }}',
        ],
        'refunded' => [
            'label' => 'Betaling terugbetaald',
            'subject' => 'Uw betaling is terugbetaald',
            'body' => "De betaling van {{ money:payment.amount }} voor factuur {{ invoice.number }} van {{ customer.name }} is terugbetaald.\n\nAfhankelijk van uw bank kan het enkele werkdagen duren voordat de terugbetaling op uw rekening staat.",
            'short' => '{{ money:payment.amount }} voor factuur {{ invoice.number }} is terugbetaald ({{ customer.name }}).',
        ],
        'webhook_invalid' => [
            'label' => 'Ongeldige betalingsmelding',
            'subject' => 'Ongeldig ondertekende melding van de betaalprovider',
            'body' => 'De handtekening van een betalingsmelding van {{ provider }} kon niet worden geverifieerd en het verzoek is geweigerd. Dit kan een aanvalspoging of een verkeerd ingestelde webhooksleutel zijn; controleer de betalingsinstellingen.',
            'short' => 'De handtekening van een melding van {{ provider }} kon niet worden geverifieerd; de melding is geweigerd.',
        ],
        'mismatch' => [
            'label' => 'Afwijkend betalingsbedrag',
            'subject' => 'Kritiek: betalingsbedrag of valuta komt niet overeen',
            'body' => 'De betaling van {{ provider }} komt niet overeen met bestelling {{ order.number }}. Verwacht: {{ expected_amount }}, ontvangen: {{ received_amount }}. De bestelling is niet automatisch afgehandeld; controleer de betaling handmatig.',
            'short' => 'Kritiek: bedragverschil bij bestelling {{ order.number }} (verwacht {{ expected_amount }}, ontvangen {{ received_amount }}).',
        ],
        'ledger_drift' => [
            'label' => 'Afwijking grootboeksaldo',
            'subject' => 'Kritiek: klantsaldo in het grootboek komt niet overeen met de documenten',
            'body' => 'Het {{ currency }}-saldo van {{ customer.name }} in het grootboek komt niet overeen met de uit de documenten berekende vordering. Verwacht: {{ expected_amount }}, in het grootboek: {{ actual_amount }}, afwijking: {{ drift }}. Er is geen automatische correctie uitgevoerd; controleer de boekingen en de bijbehorende documenten.',
            'short' => 'Kritiek: grootboekafwijking bij {{ customer.name }} (verwacht {{ expected_amount }}, in het grootboek {{ actual_amount }}, afwijking {{ drift }}).',
        ],
    ],

    'subscription' => [
        'renewal_upcoming' => [
            'label' => 'Verlenging nadert',
            'subject' => 'Uw abonnement wordt binnenkort verlengd',
            'body' => "Het abonnement {{ plan.name }} van {{ customer.name }} wordt op {{ date:subscription.renews_at }} verlengd voor {{ money:payment.amount }}.\n\nZorg ervoor dat uw betaalmethode actueel is; het abonnement beheert u in uw account.",
        ],
        'trial_ending' => [
            'label' => 'Proefperiode eindigt',
            'subject' => 'Uw proefperiode eindigt binnenkort',
            'body' => "De proefperiode van {{ plan.name }} voor {{ customer.name }} eindigt op {{ date:subscription.trial_ends_at }}. Daarna wordt het abonnement niet automatisch verlengd en vervalt uw toegang tot de dienst.\n\nWilt u zonder onderbreking doorgaan, koop dan vóór de einddatum een abonnement in uw account.",
        ],
        'renewal_failed' => [
            'label' => 'Verlenging mislukt',
            'subject' => 'Uw abonnement kon niet worden verlengd',
            'body' => "Het abonnement {{ plan.name }} van {{ customer.name }} kon niet worden verlengd; de betaling van {{ money:payment.amount }} is niet geïncasseerd. Reden: {{ reason }}\n\nWerk de betaalmethode bij om onderbreking van de dienst te voorkomen.",
            'short' => 'Het abonnement {{ plan.name }} van {{ customer.name }} kon niet worden verlengd: {{ reason }}',
        ],
        'renewed' => [
            'label' => 'Abonnement verlengd',
            'subject' => 'Uw abonnement is verlengd',
            'body' => 'Het abonnement {{ plan.name }} van {{ customer.name }} is verlengd en {{ money:payment.amount }} is afgeschreven. De volgende verlengingsdatum is {{ date:subscription.renews_at }}.',
        ],
        'cancelled' => [
            'label' => 'Abonnement opgezegd',
            'subject' => 'Uw abonnement is opgezegd',
            'body' => "Het abonnement {{ plan.name }} van {{ customer.name }} is opgezegd en eindigt op {{ date:subscription.ends_at }}.\n\nBedenkt u zich, dan kunt u het abonnement vóór de einddatum opnieuw starten.",
            'short' => 'Het abonnement {{ plan.name }} van {{ customer.name }} is opgezegd; het eindigt op {{ date:subscription.ends_at }}.',
        ],
    ],

    'billing' => [
        'invoice_issued' => [
            'label' => 'Factuur uitgegeven',
            'subject' => 'Uw factuur {{ invoice.number }} staat klaar',
            'body' => "Factuur {{ invoice.number }} is uitgegeven aan {{ customer.name }}. Bedrag: {{ money:invoice.total }}, vervaldatum: {{ date:invoice.due_at }}.\n\nU kunt de factuur in uw account bekijken en downloaden.",
        ],
        'invoice_overdue' => [
            'label' => 'Factuur achterstallig',
            'subject' => 'Factuur {{ invoice.number }} is achterstallig',
            'body' => "Factuur {{ invoice.number }} ({{ money:invoice.total }}) voor {{ customer.name }} had op {{ date:invoice.due_at }} betaald moeten zijn; de betaling is nog niet ontvangen.\n\nVoldoe het bedrag zo snel mogelijk, zodat de dienst niet wordt verstoord.",
            'short' => 'Factuur {{ invoice.number }} is achterstallig ({{ customer.name }}, {{ money:invoice.total }}).',
        ],
    ],

    'support' => [
        'ticket_received' => [
            'label' => 'Aanvraag ontvangen',
            'subject' => 'Wij hebben uw supportaanvraag ontvangen (#{{ ticket.number }})',
            'body' => "Wij hebben uw supportaanvraag “{{ ticket.subject }}” ontvangen. Uw ticketnummer is {{ ticket.number }}.\n\nOns team neemt binnenkort contact met u op. U kunt op deze e-mail antwoorden om aanvullende informatie toe te voegen.",
        ],
        'ticket_lookup' => [
            'label' => 'Link naar supportaanvragen',
            'subject' => 'Uw link naar uw supportaanvragen',
            'body' => "Gebruik de onderstaande link om uw supportaanvragen te bekijken. De link is beperkt geldig en is alleen naar uw adres verzonden.\n\nHebt u dit verzoek niet gedaan, dan kunt u deze e-mail negeren.",
        ],
        'ticket_created' => [
            'label' => 'Nieuw supportticket',
            'subject' => 'Nieuw supportticket: #{{ ticket.number }}',
            'short' => '{{ customer.name }} heeft een nieuw ticket geopend: #{{ ticket.number }} — {{ ticket.subject }}',
        ],
        'ticket_assigned' => [
            'label' => 'Ticket toegewezen',
            'subject' => 'Er is een supportticket aan u toegewezen: #{{ ticket.number }}',
            'body' => 'Ticket #{{ ticket.number }} “{{ ticket.subject }}” is door {{ assigned_by }} aan u toegewezen.',
            'short' => 'Ticket #{{ ticket.number }} is aan u toegewezen ({{ assigned_by }}).',
        ],
        'ticket_replied_staff' => [
            'label' => 'Ticket beantwoord',
            'subject' => 'Uw supportaanvraag heeft een antwoord gekregen (#{{ ticket.number }})',
            'body' => "{{ agent.name }} heeft gereageerd op uw aanvraag “{{ ticket.subject }}”:\n\n> {{ reply.excerpt }}\n\nVia de onderstaande link ziet u het volledige antwoord en kunt u reageren; u kunt ook gewoon op deze e-mail antwoorden.",
        ],
        'ticket_replied_customer' => [
            'label' => 'Klantreactie',
            'subject' => 'Reactie van de klant op ticket #{{ ticket.number }}',
            'short' => '{{ customer.name }} heeft gereageerd op ticket #{{ ticket.number }}: {{ ticket.subject }}',
        ],
        'ticket_sla_warning' => [
            'label' => 'SLA-waarschuwing',
            'subject' => 'SLA-deadline nadert: #{{ ticket.number }}',
            'body' => 'De SLA-doeltijd van ticket #{{ ticket.number }} “{{ ticket.subject }}” loopt af op {{ datetime:sla.due_at }}. Behandel het ticket met voorrang om een overschrijding te voorkomen.',
            'short' => 'De SLA-doeltijd van ticket #{{ ticket.number }} loopt af op {{ datetime:sla.due_at }}.',
        ],
        'ticket_sla_breached' => [
            'label' => 'SLA overschreden',
            'subject' => 'Kritiek: SLA overschreden: #{{ ticket.number }}',
            'body' => 'De SLA-doeltijd ({{ datetime:sla.due_at }}) van ticket #{{ ticket.number }} “{{ ticket.subject }}” is overschreden. Behandel het ticket onmiddellijk en escaleer indien nodig.',
            'short' => 'Kritiek: de SLA-doeltijd ({{ datetime:sla.due_at }}) van ticket #{{ ticket.number }} is overschreden.',
        ],
        'ticket_resolved' => [
            'label' => 'Ticket opgelost',
            'subject' => 'Uw supportaanvraag is opgelost (#{{ ticket.number }})',
            'body' => "Uw aanvraag “{{ ticket.subject }}” is als opgelost gemarkeerd.\n\nHoudt het probleem aan, dan kunt u het ticket heropenen door erop te antwoorden.",
        ],
        'csat_request' => [
            'label' => 'Tevredenheidsenquête',
            'subject' => 'Hoe was de ondersteuning die u kreeg?',
            'body' => 'Uw aanvraag #{{ ticket.number }} “{{ ticket.subject }}” is opgelost. Het beoordelen van de service kost slechts enkele seconden en uw feedback helpt ons de support te verbeteren.',
        ],
    ],

    'monitoring' => [
        'installation_down' => [
            'label' => 'Installatie uitgevallen',
            'subject' => 'Installatie onbereikbaar: {{ installation.name }}',
            'body' => "De installatie {{ installation.name }} ({{ installation.domain }}) is sinds {{ datetime:since }} onbereikbaar. Reden: {{ reason }}\n\nBekijk de status van de installatie en de laatste controleresultaten op de monitoringpagina.",
            'short' => 'Kritiek: {{ installation.name }} ({{ installation.domain }}) is sinds {{ datetime:since }} onbereikbaar: {{ reason }}',
        ],
        'installation_degraded' => [
            'label' => 'Installatie vertraagd',
            'subject' => 'Prestaties van installatie verminderd: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) reageert traag: {{ reason }}',
        ],
        'installation_stale' => [
            'label' => 'Installatie zonder signaal',
            'subject' => 'Geen signaal van installatie: {{ installation.name }}',
            'short' => 'Sinds {{ datetime:last_seen_at }} is er geen signaal ontvangen van {{ installation.name }} ({{ installation.domain }}).',
        ],
        'installation_flapping' => [
            'label' => 'Installatie instabiel',
            'subject' => 'Status van installatie fluctueert: {{ installation.name }}',
            'short' => '{{ installation.name }} ({{ installation.domain }}) is in korte tijd {{ transitions }} keer van status gewisseld.',
        ],
        'installation_recovered' => [
            'label' => 'Installatie hersteld',
            'subject' => 'Installatie weer bereikbaar: {{ installation.name }}',
            'body' => 'De installatie {{ installation.name }} ({{ installation.domain }}) is weer bereikbaar. Storingsduur: {{ duration }}.',
            'short' => '{{ installation.name }} is weer bereikbaar (storingsduur: {{ duration }}).',
        ],
        'incident_opened' => [
            'label' => 'Incident geopend',
            'subject' => 'Storing in de dienst: {{ incident.title }}',
            'body' => "Er is een storing geopend: {{ incident.title }}\n\n{{ incident.summary }}\n\nU kunt de voortgang volgen op de statuspagina en in het monitoringpaneel.",
            'short' => 'Incident geopend: {{ incident.title }}',
        ],
        'incident_resolved' => [
            'label' => 'Incident opgelost',
            'subject' => 'Storing in de dienst opgelost: {{ incident.title }}',
            'body' => "De volgende storing is opgelost: {{ incident.title }}\n\n{{ incident.summary }}\n\nOnze excuses voor het ongemak.",
            'short' => 'Incident opgelost: {{ incident.title }}',
        ],
    ],

    'seo' => [
        'security_txt_expiring' => [
            'label' => 'security.txt verloopt',
            'subject' => 'Het bestand security.txt verloopt binnenkort',
            'body' => 'Het bestand security.txt verloopt op {{ date:expires_at }}, dus over {{ days:days_left }}. Vernieuw het bestand zodat beveiligingsonderzoekers actuele contactgegevens blijven vinden.',
            'short' => 'Het bestand security.txt verloopt over {{ days:days_left }} ({{ date:expires_at }}).',
        ],
        'audit_regression' => [
            'label' => 'SEO-audit verslechterd',
            'subject' => 'In de SEO-audit is een verslechtering vastgesteld',
            'short' => 'De laatste SEO-audit heeft {{ issue_count }} nieuwe problemen gevonden.',
        ],
    ],

    'pwa' => [
        'health_degraded' => [
            'label' => 'PWA-gezondheid verslechterd',
            'subject' => 'De gezondheidscontrole van de app (PWA) meldt problemen',
            'short' => 'Het PWA-gezondheidsrapport bevat {{ issue_count }} problemen.',
        ],
    ],

    'system' => [
        'digest_daily' => [
            'label' => 'Dagelijks overzicht',
            'subject' => 'Uw dagelijkse meldingenoverzicht: {{ digest.count }} meldingen',
            'body' => "In de afgelopen 24 uur heeft u {{ digest.count }} meldingen met lage prioriteit ontvangen:\n\n{{ digest.items }}\n\nU kunt dit overzicht uitschakelen op de pagina ‘Mijn meldingsvoorkeuren’.",
        ],
        'queue_failures_high' => [
            'label' => 'Veel wachtrijfouten',
            'subject' => 'Het aantal mislukte wachtrijtaken heeft de drempel overschreden',
            'body' => 'Het aantal mislukte wachtrijtaken is gestegen tot {{ failed_count }} (drempel: {{ threshold }}). Bekijk de mislukte taken; probeer ze opnieuw of verhelp zo nodig de oorzaak.',
            'short' => 'Mislukte wachtrijtaken: {{ failed_count }} (drempel: {{ threshold }}).',
        ],
        'mail_failover_activated' => [
            'label' => 'E-mailfailover geactiveerd',
            'subject' => 'Het verzenden van e-mail is overgeschakeld naar het reservestuurprogramma',
            'body' => 'Omdat het primaire e-mailstuurprogramma ({{ from_driver }}) niet reageerde, is het verzenden overgezet naar het reservestuurprogramma ({{ to_driver }}). Controleer de instellingen van het primaire stuurprogramma en de status van de provider.',
            'short' => 'Het verzenden van e-mail is overgeschakeld van {{ from_driver }} naar {{ to_driver }}.',
        ],
        'mail_bounce_rate_high' => [
            'label' => 'Hoog bouncepercentage e-mail',
            'subject' => 'Het bouncepercentage van e-mail heeft de drempel overschreden',
            'body' => 'Het aandeel definitief geweigerde e-mails is gestegen tot {{ bounce_rate }}% (drempel: {{ threshold }}%). Controleer, om de reputatie van het afzenderdomein te beschermen, de ontvangerslijst en de DNS-records (SPF, DKIM, DMARC).',
            'short' => 'Bouncepercentage e-mail: {{ bounce_rate }}% (drempel: {{ threshold }}%).',
        ],
        'sms_balance_low' => [
            'label' => 'Laag sms-saldo',
            'subject' => 'Het saldo bij de sms-provider is onder de drempel gedaald',
            'body' => 'Het saldo bij de sms-provider is gedaald tot {{ balance }} (drempel: {{ threshold }}). Zodra het saldo op is, kunnen er geen sms-meldingen meer worden verstuurd; waardeer het saldo op.',
            'short' => 'Sms-saldo is laag: {{ balance }} (drempel: {{ threshold }}).',
        ],
        'sms_failure_spike' => [
            'label' => 'Piek in sms-fouten',
            'subject' => 'Piek in mislukte sms-verzendingen',
            'body' => 'Het percentage mislukte sms’jes is bij de laatste verzendingen gestegen tot {{ failure_rate }}%. Controleer de inloggegevens van de provider, het saldo en de goedkeuring van de afzender-ID.',
            'short' => 'Het percentage mislukte sms’jes is gestegen tot {{ failure_rate }}%.',
        ],
        'scheduler_stalled' => [
            'label' => 'Planner gestopt',
            'subject' => 'Kritiek: geplande taken worden niet uitgevoerd',
            'body' => 'Het laatste signaal van de planner is ontvangen op {{ datetime:last_seen_at }}. Geplande taken (koersupdates, licentiecontroles, back-ups) worden mogelijk niet uitgevoerd; controleer de cron-regel op de server.',
            'short' => 'Kritiek: de planner is gestopt; laatste signaal {{ datetime:last_seen_at }}.',
        ],
        'backup_failed' => [
            'label' => 'Back-up mislukt',
            'subject' => 'Back-up mislukt: {{ backup.name }}',
            'body' => "De back-up “{{ backup.name }}” kon niet worden voltooid. Reden: {{ reason }}\n\nZonder een gezonde back-up bestaat er risico op gegevensverlies; los het probleem op en start de back-up handmatig opnieuw.",
            'short' => 'Back-up mislukt: {{ backup.name }} — {{ reason }}',
        ],
        'health_check_failed' => [
            'label' => 'Gezondheidscontrole mislukt',
            'subject' => 'Systeemgezondheidscontrole mislukt: {{ check.name }}',
            'body' => "De gezondheidscontrole “{{ check.name }}” is mislukt: {{ reason }}\n\nBekijk de details op de pagina met de systeemgezondheid.",
            'short' => 'Gezondheidscontrole mislukt: {{ check.name }} — {{ reason }}',
        ],
        'disk_space_low' => [
            'label' => 'Weinig schijfruimte',
            'subject' => 'De schijfruimte op de server raakt op',
            'body' => 'Het schijfgebruik heeft {{ usage_percent }}% bereikt (drempel: {{ threshold }}%). Als de schijf vol raakt, kunnen back-ups, uploads en databaseschrijfacties stoppen; ruim oude back-ups en logboeken op.',
            'short' => 'Schijfgebruik: {{ usage_percent }}% (drempel: {{ threshold }}%).',
        ],
    ],

    'webhook' => [
        'endpoint_disabled' => [
            'label' => 'Webhook-eindpunt uitgeschakeld',
            'subject' => 'Webhook-eindpunt uitgeschakeld: {{ endpoint.name }}',
            'body' => "Het webhook-eindpunt “{{ endpoint.name }}” is uitgeschakeld. Reden: {{ reason }}\n\nHerstel het eindpunt en schakel het op de webhookpagina opnieuw in.",
            'short' => 'Het webhook-eindpunt “{{ endpoint.name }}” is uitgeschakeld: {{ reason }}',
        ],
    ],

    'api' => [
        'token_expiring' => [
            'label' => 'API-token verloopt',
            'subject' => 'Uw API-token verloopt binnenkort: {{ token.name }}',
            'body' => 'Het API-token “{{ token.name }}” verloopt op {{ date:token.expires_at }}, dus over {{ days:days_left }}. Maak een nieuw token aan, zodat integraties die dit token gebruiken niet worden onderbroken.',
            'short' => 'Het API-token “{{ token.name }}” verloopt over {{ days:days_left }}.',
        ],
        'token_abuse_suspected' => [
            'label' => 'Misbruik van API-token',
            'subject' => 'Verdacht gebruik van een API-token: {{ token.name }}',
            'body' => 'Met het token “{{ token.name }}” zijn vanaf {{ ip }} {{ attempts }} opeenvolgende geweigerde of afgeknepen verzoeken gedaan. Het token is mogelijk gecompromitteerd; trek het zo nodig in.',
            'short' => 'Verdacht gebruik van het token “{{ token.name }}”: {{ attempts }} geweigerde verzoeken vanaf {{ ip }}.',
        ],
    ],

];
