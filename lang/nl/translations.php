<?php

return [
    'title' => 'Vertalingenbeheer',
    'heading' => 'Vertalingenbeheer',
    'columns' => [
        'group' => 'Bestand',
        'key' => 'Sleutel',
    ],
    'status' => [
        'missing' => 'Ontbreekt',
        'overridden' => 'Bewerkt',
    ],
    'stats' => [
        'missing' => ':locale: :count ontbreken',
        'complete' => ':locale: compleet',
    ],
    'filters' => [
        'group' => 'Bestand',
        'missing_locale' => 'Taal met ontbrekende vertaling',
        'any_missing' => 'Ontbreekt in een willekeurige taal',
        'overridden' => 'Alleen bewerkte',
    ],
    'actions' => [
        'edit' => 'Bewerken',
        'edit_heading' => 'Vertaling bewerken',
        'revert' => 'Terug naar bestandswaarde',
        'revert_heading' => 'Terug naar de bestandswaarde?',
        'revert_description' => 'Alle in het paneel ingevoerde waarden voor deze sleutel worden verwijderd; de waarden uit de taalbestanden gelden weer.',
        'export' => 'Exporteren',
        'export_scope' => 'Bereik',
        'export_overrides' => 'Alleen in het paneel bewerkte',
        'export_all' => 'Alle vertalingen',
    ],
    'form' => [
        'key' => 'Sleutel',
        'file_value' => 'Bestandswaarde: :value',
        'hint' => 'Een leeg veld of de bestandswaarde invoeren zet terug naar de bestandswaarde. Plaatshouders (bijv. :name) moeten ongewijzigd blijven.',
    ],
    'notifications' => [
        'saved' => 'Vertaling opgeslagen.',
        'reverted' => 'Teruggezet naar de bestandswaarde.',
    ],
    'validation' => [
        'placeholders' => 'De plaatshouders moeten overeenkomen met de brontekst. Verwacht: :expected',
        'too_long' => 'Een vertaling mag maximaal :max tekens lang zijn.',
        'readonly_group' => 'Deze vertaalgroep (:group) bevat beveiligingsmeldingen en kan niet via het paneel worden gewijzigd.',
        'no_html' => 'Een vertaling moet platte tekst zijn; de tekens "<" en ">" zijn niet toegestaan.',
        'critical_group' => 'Deze vertaalgroep (:group) bevat kritieke teksten zoals e-mails, bevestigingen en rechtenteksten; alleen gebruikers met het recht voor kritieke vertalingen mogen haar wijzigen.',
        'no_links' => 'Vertalingen mogen geen links bevatten; links die niet in de brontekst staan (URL’s, “[tekst](url)”, mailto:) worden niet geaccepteerd.',
        'plural' => 'De meervoudsstructuur moet overeenkomen met de brontekst (scheidingstekens “|” en selectors {n} / [n,m]). Verwacht: :expected',
    ],
];
