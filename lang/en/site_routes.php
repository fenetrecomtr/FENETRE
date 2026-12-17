<?php

/*
| Genel site: yol dizini komut çıktısı.
*/

return [
    'actions' => [
        'rebuild' => 'Rebuild URLs',
        'rebuild_heading' => 'Rebuild Site URLs?',
        'rebuild_description' => 'Every page, post and profile URL is recalculated with the current URL rules. Old URLs that change redirect permanently (301) to the new ones; content is not changed.',
        'rebuild_failed' => 'URLs could not be rebuilt: :message',
    ],
    'commands' => [
        'routes_rebuilt' => 'Route index rebuilt: :count current route.|Route index rebuilt: :count current routes.',
    ],
];
