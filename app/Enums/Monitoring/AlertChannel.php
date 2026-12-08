<?php

namespace App\Enums\Monitoring;

use Filament\Support\Contracts\HasLabel;

/** İzleme uyarılarının gönderildiği kanallar (yönetici veritabanı bildirimi ve e-posta). */
enum AlertChannel: string implements HasLabel
{
    case Database = 'database';
    case Mail = 'mail';

    public function getLabel(): string
    {
        return __('monitoring.channels.'.$this->value);
    }
}
