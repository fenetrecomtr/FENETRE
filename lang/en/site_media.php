<?php

/*
| Medya klasör haritası etiketleri, tohum görsellerinin alternatif metinleri ve `site:media-relayout` çıktısı.
| Klasör haritasının kendisi `App\Support\Media\MediaFolders` sınıfındadır.
*/

return [
    'folders' => [
        'genel' => 'General',
        'marka' => 'Brand',
        'ikon' => 'Icons',
        'kurumsal' => 'Corporate',
        'hizmetler' => 'Services',
        'erp-crm' => 'ERP and CRM',
        'referanslar' => 'References',
        'projeler' => 'Projects',
        'blog' => 'Blog',
        'belgeler' => 'Documents',
    ],

    'command' => [
        'nothing' => 'There is no media to move; every record is already in the folder layout.',
        'collection' => 'Collection',
        'from' => 'Current Path',
        'to' => 'New Path',
        'meaningless' => ':count file has a name made only of digits; upload it again with a meaningful name.|:count files have names made only of digits; upload them again with a meaningful name.',
        'dry_run' => ':count record will be moved. Run the command with --apply to apply the plan.|:count records will be moved. Run the command with --apply to apply the plan.',
        'applied' => ':count record was moved.|:count records were moved.',
    ],

    'alt' => [
        'logo' => 'Placeholder logo mark shown until the brand logo is uploaded',
        'share' => 'Default share image with a logo mark and placeholder text lines',
        'app_icon' => 'Application icon source with a logo mark on a solid background',
        'company' => 'Schematic illustration of team member cards and company figures',
        'setup' => 'Schematic illustration of server units and a completed installation check',
        'migration' => 'Schematic illustration of a spreadsheet moving into a system record list',
        'training' => 'Schematic illustration of a training board with steps and participants',
        'support' => 'Schematic illustration of a support conversation and a ticket card',
        'reference_retail' => 'Schematic illustration of a customer reference card for a retail business with a quote and three key figures',
        'reference_manufacturing' => 'Schematic illustration of a customer reference card for a manufacturer with a quote and three key figures',
        'reference_services' => 'Schematic illustration of a customer reference card for a service business with a quote and three key figures',
        'project_rollout' => 'Schematic illustration of a project timeline made of phased bars',
        'project_data_migration' => 'Schematic illustration of a progress ring and migration stages',
        'project_integration' => 'Schematic illustration of a central system connected to six other systems',
    ],
];
