<?php

namespace App\Services\Search\Panel\Documents;

use App\Auth\Permission;
use App\Models\User;
use App\Services\Search\SearchEntityType;
use Illuminate\Database\Eloquent\Model;

/** Panel kullanıcısı: ad ve e-posta ile bulunur; yalnız `users.view` izni olan kullanıcılara gösterilir. */
final class UserDocumentBuilder extends BaseDocumentBuilder
{
    public function type(): SearchEntityType
    {
        return SearchEntityType::User;
    }

    public function model(): string
    {
        return User::class;
    }

    public function watchedAttributes(): array
    {
        return ['name', 'email'];
    }

    /** @param  User  $record */
    public function build(Model $record): array
    {
        return [new SearchDocumentData(
            type: SearchEntityType::User,
            publicId: $record->public_id,
            title: $record->name,
            subtitle: $record->email,
            keywords: [$record->email],
            requiredPermission: Permission::UsersView->value,
            sourceUpdatedAt: $record->updated_at,
        )];
    }
}
