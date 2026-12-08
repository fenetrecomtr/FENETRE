<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Enums\Comms\NotificationCategory;
use App\Enums\UserRole;
use App\Models\Comms\CommsTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Mesaj şablonları. Şablonlar katalogdan gelir: oluşturma ve silme yoktur (sistem şablonu).
 * Editör yalnızca ürün ve pazarlama kategorisindeki şablonları düzenleyebilir; güvenlik, hesap, faturalama
 * ve operasyon iletileri Yönetici ve Sahip'e kalır. Test gönderimi ve sıfırlama ayrı (kritik) izinlerdir.
 */
class CommsTemplatePolicy extends PermissionPolicy
{
    /** Editörün düzenleyebildiği kategoriler. */
    private const EDITOR_CATEGORIES = [NotificationCategory::Product, NotificationCategory::Marketing];

    protected function group(): string
    {
        return 'message_templates';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Model $record): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        if (! $record instanceof CommsTemplate || ! $user->hasPermission(Permission::MessageTemplatesUpdate)) {
            return false;
        }

        return $user->role !== UserRole::Editor || $this->editorMayEdit($record);
    }

    public function preview(User $user, CommsTemplate $template): bool
    {
        return $user->hasPermission(Permission::MessageTemplatesPreview);
    }

    public function sendTest(User $user, CommsTemplate $template): bool
    {
        return $user->hasPermission(Permission::MessageTemplatesSendTest);
    }

    public function reset(User $user, CommsTemplate $template): bool
    {
        return $user->hasPermission(Permission::MessageTemplatesReset) && ! $template->isDefault();
    }

    /** Editör sınırı: şablonun olayı ürün/pazarlama kategorisinde mi? */
    private function editorMayEdit(CommsTemplate $template): bool
    {
        return in_array($template->event->spec()->category, self::EDITOR_CATEGORIES, true);
    }
}
