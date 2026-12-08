<?php

/*
| System surfaces of the public site: the recovery area on error pages (search, main sections, actions) and the offline page.
| Error titles and messages live in `ops_errors`; e-mail copy lives in `site_ops.mail`.
*/

return [
    'errors' => [
        'status_label' => 'Error Code',
        'home' => 'Back to Home',
        'retry' => 'Try Again',
        'search_title' => 'Search the Site',
        'search_label' => 'Search Term',
        'search_placeholder' => 'What were you looking for?',
        'search_submit' => 'Search',
        'sections_title' => 'Main Sections',
        'sections_hint' => 'You can reach what you need through these sections.',
    ],
    'offline' => [
        'title' => 'No Connection',
        'body' => 'You appear to be offline. This page refreshes on its own once your connection is back, or you can try again now.',
        'retry' => 'Try Again',
    ],
];
