<?php

namespace App\Services\Search;

use Filament\Support\Icons\Heroicon;

/** Panel aramasında bir belgenin kaynak varlık türü (`search_documents.entity_type`). */
enum SearchEntityType: string
{
    case Customer = 'customer';
    case Installation = 'installation';
    case License = 'license';
    case Ticket = 'ticket';
    case Order = 'order';
    case Invoice = 'invoice';
    case User = 'user';
    case Page = 'page';
    case Post = 'post';

    /** Sonuç satırında kullanılan simge (kaynağın gezinti simgesiyle aynı; tek Heroicons seti). */
    public function icon(): Heroicon
    {
        return match ($this) {
            self::Customer => Heroicon::OutlinedUsers,
            self::Installation => Heroicon::OutlinedServerStack,
            self::License => Heroicon::OutlinedKey,
            self::Ticket => Heroicon::OutlinedLifebuoy,
            self::Order => Heroicon::OutlinedShoppingCart,
            self::Invoice => Heroicon::OutlinedReceiptPercent,
            self::User => Heroicon::OutlinedUserCircle,
            self::Page => Heroicon::OutlinedDocumentText,
            self::Post => Heroicon::OutlinedNewspaper,
        };
    }
}
