<?php

namespace App\Enums\Cms;

use App\Models\Module;
use App\Models\Plan;

/** Katalog profilinin bağlandığı katalog varlığı: plan veya modül. */
enum CatalogSubject: string
{
    case Plan = 'plan';
    case Module = 'module';

    /** @return class-string<Plan|Module> */
    public function modelClass(): string
    {
        return match ($this) {
            self::Plan => Plan::class,
            self::Module => Module::class,
        };
    }

    /** Bu varlığın dizin sayfasını taşıyan sayfa türü (fiyatlar / modüller). */
    public function indexPageKind(): PageKind
    {
        return match ($this) {
            self::Plan => PageKind::Pricing,
            self::Module => PageKind::ModulesIndex,
        };
    }
}
