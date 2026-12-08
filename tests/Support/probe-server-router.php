<?php

/*
| Gerçek HTTP işleyicisini sınayan testlerin yerel sahte hedef sunucusu (php -S yönlendiricisi).
| /up kısa bir gövde, /big 100 KB'lık gövde (sonunda anahtar sözcük) döner.
*/

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/big') {
    echo str_repeat('a', 100000).'needle';

    return;
}

echo 'service nominal';
