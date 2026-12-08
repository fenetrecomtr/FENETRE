<?php

namespace App\Support\Shortcuts;

/** Tarayıcı betiğinin bir kısayol için çalıştırabileceği eylem türleri. */
enum ShortcutAction: string
{
    /** Genel arama alanına odaklanır (kenar çubuğu kapalıysa açar). */
    case FocusSearch = 'focus-search';

    /** `target` adresine gider. */
    case Navigate = 'navigate';

    /** Kısayol yardım penceresini açar. */
    case OpenHelp = 'open-help';

    /** `target` CSS seçicisiyle bulunan görünür öğeye tıklar (örn. sayfa başlığındaki "yeni" bağlantısı). */
    case Click = 'click';

    /** Odaktaki arama alanından çıkar; açık pencereleri Filament kendisi kapatır. */
    case Dismiss = 'dismiss';
}
