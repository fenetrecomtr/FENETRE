<?php

// Panel dışı web uçları (destek portalı, ödeme dönüşü, faturalama portalı) `routes/web/*.php` altındadır; her alan kendi dosyasını ekler.
foreach (glob(__DIR__.'/web/*.php') ?: [] as $webFile) {
    require $webFile;
}
