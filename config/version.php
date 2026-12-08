<?php

/*
|--------------------------------------------------------------------------
| Sürüm (SemVer) — kaynak: proje kökündeki `VERSION` dosyası
|--------------------------------------------------------------------------
*/

return [

    'current' => is_file(base_path('VERSION')) ? trim((string) file_get_contents(base_path('VERSION'))) : '0.0.0',
];
