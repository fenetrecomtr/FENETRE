<?php

/*
| Dış kanal altyapısı metinleri: e-posta DNS sağlık denetimi ve kanal komutlarının çıktıları.
*/

return [
    'dns' => [
        'no_domain' => 'Het afzenderdomein kon niet worden bepaald; stel het e-mailadres van de afzender of de DNS-domeininstelling in.',
        'spf_missing' => 'Er is geen SPF-record gevonden. Voeg een TXT-record “v=spf1” toe dat uw verzendservers autoriseert.',
        'spf_multiple' => 'Er bestaat meer dan één SPF-record. Ontvangers beschouwen dit als een fout; voeg ze samen tot één record.',
        'spf_permissive' => 'Het SPF-record staat elke afzender toe. Sluit het record af met “~all” of “-all”.',
        'spf_ok' => 'Het SPF-record is geldig.',
        'dkim_no_selector' => 'Er is geen DKIM-selector geconfigureerd; voeg de te controleren selector toe in de instellingen.',
        'dkim_missing' => 'Voor de selector “:selector” is geen geldige openbare DKIM-sleutel gevonden.',
        'dkim_ok' => 'De openbare DKIM-sleutel voor de selector “:selector” is geldig.',
        'dmarc_missing' => 'Er is geen DMARC-record gevonden. Voeg een TXT-record “v=DMARC1” toe op de naam “_dmarc”.',
        'dmarc_monitoring_only' => 'Het DMARC-beleid is alleen bedoeld voor monitoring (“p=none”). Schakel over naar “quarantine” of “reject” wanneer u er klaar voor bent.',
        'dmarc_ok' => 'Het DMARC-record is geldig en er is een afdwingend beleid actief.',
    ],
    'commands' => [
        'inbound_not_configured' => 'De bouncemailbox is niet geconfigureerd; het ophalen is overgeslagen.',
        'inbound_done' => ':read berichten gelezen: :processed verwerkt, :ignored genegeerd, :duplicate dubbel.',
        'prune_done' => 'Verzendlogboek opgeschoond: :bodies_purged inhouden geleegd, :messages_deleted records verwijderd, :inbound_deleted inkomende gebeurtenissen verwijderd.',
        'digest_more' => '... en :count melding meer|... en :count meldingen meer',
        'digests_done' => 'Dagelijks overzicht verwerkt: :count overzicht verzonden.|Dagelijks overzicht verwerkt: :count overzichten verzonden.',
        'sms_reports_done' => 'Sms-rapporten verwerkt: :processed bijgewerkt, :ignored genegeerd, :duplicate dubbel.',
        'dns_check' => 'Controle',
        'dns_status' => 'Status',
        'dns_host' => 'DNS-naam',
        'dns_message' => 'Details',
    ],
];
