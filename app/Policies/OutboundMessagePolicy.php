<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Enums\Comms\MessageStatus;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Gönderim günlüğü: salt-ekleme kayıt. Yalnız görüntüleme, dışa aktarma, alıcıyı gösterme ve yeniden gönderme vardır;
 * oluşturma, değiştirme ve silme hiçbir role açılmaz. Yeniden gönderme Destek rolüne verilmez (bilet yanıtı akışı kullanılır).
 */
class OutboundMessagePolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'message_log';
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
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

    /** Başarısız ya da sekmiş (geri dönen) mesaj yeniden gönderilebilir; teslim edilmiş mesaj tekrarlanmaz. */
    public function resend(User $user, OutboundMessage $message): bool
    {
        return $user->hasPermission(Permission::MessageLogResend)
            && in_array($message->status, [MessageStatus::Failed, MessageStatus::Bounced], true);
    }

    public function revealRecipient(User $user, OutboundMessage $message): bool
    {
        return $user->hasPermission(Permission::MessageLogRevealRecipient);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission(Permission::MessageLogExport);
    }
}
