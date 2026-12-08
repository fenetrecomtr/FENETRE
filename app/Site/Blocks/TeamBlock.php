<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;

/** Ekip listesi (1-40 kişi), birime göre gruplanır. Kişi bilgilerinin yayın izni editörün sorumluluğundadır. */
final class TeamBlock extends Block
{
    public function icon(): string
    {
        return 'heroicon-o-user-group';
    }

    protected function fields(): array
    {
        return [
            BlockField::text('title', max: 160),
            BlockField::textarea('description', max: 600),
            BlockField::repeater('items', [
                BlockField::text('name', required: true, max: 120),
                BlockField::text('role', required: true, max: 120),
                BlockField::text('department', max: 80),
                BlockField::text('location', max: 80),
                BlockField::email('email'),
                BlockField::url('url'),
                BlockField::media('avatar'),
            ], min: 1, max: 40),
        ];
    }

    /** @return list<BlockSet> */
    public function sets(): array
    {
        return [BlockSet::Page, BlockSet::Home];
    }
}
