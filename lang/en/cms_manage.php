<?php

/*
| İçerik paneli: menüler, karşılaştırma özellikleri ve plan/modül sayfaları (katalog profilleri) etiketleri.
*/

return [
    'menus' => [
        'model' => 'Menu',
        'plural' => 'Menus',
        'items' => 'Menu Items',
        'location' => 'Location',
        'type' => 'Target Type',
        'target' => 'Target',
        'route_name' => 'Route Name',
        'url' => 'URL',
        'parent' => 'Parent Item',
        'parent_hint' => 'Leave empty for a top-level item; at most two levels are supported.',
        'label' => 'Label',
        'description' => 'Description',
        'icon' => 'Icon',
        'icon_hint' => 'Example: heroicon-o-bolt. Optional.',
        'image' => 'Image',
        'image_hint' => 'Featured card image. Child items only: an item with an image appears in the mega menu as a card with title, description and image. Optional.',
        'is_cta' => 'Highlighted Button',
        'new_tab' => 'Open in New Tab',
    ],
    'features' => [
        'model' => 'Feature Group',
        'plural' => 'Comparison Features',
        'rows' => 'Feature Rows',
        'row_label' => 'Feature Name',
        'hint' => 'Hint',
        'module' => 'Linked Module',
        'module_hint' => 'When a module is selected, cells come from the plan-module relationship automatically; no manual values.',
        'cells' => 'Plan Values',
        'plan' => 'Plan',
        'value' => 'Value',
        'value_text' => 'Text',
    ],
    'profiles' => [
        'model' => 'Catalog Profile',
        'plural' => 'Plan and Module Pages',
        'headline' => 'Headline',
        'tagline' => 'Tagline',
        'features' => 'Features',
        'feature_title' => 'Feature Title',
        'feature_text' => 'Feature Text',
        'subject' => 'Linked Record',
        'subject_type' => 'Type',
        'subject_name' => 'Plan or Module',
        'subjects' => [
            'plan' => 'Plan',
            'module' => 'Module',
        ],
    ],
];
