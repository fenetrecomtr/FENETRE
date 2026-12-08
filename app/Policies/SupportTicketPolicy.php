<?php

namespace App\Policies;

use App\Auth\Permission;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Destek talepleri. Silme yalnız spam veya kapalı taleplerde mümkündür (iletiler asla silinmez);
 * kalıcı silme hiç kimseye açık değildir. Sahip bypass'ı kayıt durumu değişmezlerini aşamaz.
 */
class SupportTicketPolicy extends PermissionPolicy
{
    protected function group(): string
    {
        return 'tickets';
    }

    public function delete(User $user, Model $record): bool
    {
        return $record instanceof Ticket
            && ! $record->trashed()
            && ($record->is_spam || $record->status->value === 'closed')
            && parent::delete($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return parent::deleteAny($user);
    }

    public function restore(User $user, Model $record): bool
    {
        return $record instanceof Ticket && $record->trashed() && parent::restore($user, $record);
    }

    /** Kalıcı silme yoktur: talep ve iletiler denetim kaydıdır. */
    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    /** Atama ve kuyruk taşıma. */
    public function assign(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::TicketsAssign);
    }

    /** Birleştirme ve bölme. */
    public function merge(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::TicketsMerge);
    }

    public function export(User $user): bool
    {
        return $user->hasPermission(Permission::TicketsExport);
    }

    /** KVKK/GDPR anonimleştirme. */
    public function anonymize(User $user, Ticket $ticket): bool
    {
        return $user->hasPermission(Permission::TicketsAnonymize);
    }
}
