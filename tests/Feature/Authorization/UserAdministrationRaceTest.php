<?php

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Users\UserAdministration;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Gerçek eşzamanlılık: iki ayrı veritabanı bağlantısı (iki işlem) kullanılır. RefreshDatabase'in dış işlemi
 * önce kesinleştirilir ki ikinci bağlantı verileri görebilsin; test sonunda oluşturulan her şey elle silinir.
 */

/** İkinci (eşzamanlı istek gibi davranan) bağlantı. */
function peerConnection(): Connection
{
    config(['database.connections.peer' => config('database.connections.'.config('database.default'))]);
    DB::purge('peer');

    return DB::connection('peer');
}

/** Sunucu, kilit bekleyen sorguyu hızla bırakır; test saniyeler değil milisaniyelerle çalışır. */
function failFastOnLocks(): void
{
    DB::statement('SET SESSION innodb_lock_wait_timeout = 1');
}

/** @param  list<int>  $ids */
function purgeCommittedUsers(array $ids): void
{
    DB::table('activity_log')->truncate();
    DB::table('users')->whereIn('id', $ids)->delete();
    DB::purge('peer');
}

it('re-reads a stale target under a row lock and refuses a rank bypass', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->editor()->create();
    DB::commit();

    try {
        $this->actingAs($admin);
        $stale = User::findOrFail($target->id);       // Sayfa açıldığı andaki kayıt: Editör.

        // Başka bir istek hedefi arada Sahip'e terfi ettirir.
        User::whereKey($target->id)->update(['role' => UserRole::Owner->value]);

        expect(fn () => app(UserAdministration::class)->setActive($stale, false))->toThrow(AuthorizationException::class)
            ->and(fn () => app(UserAdministration::class)->delete($stale))->toThrow(AuthorizationException::class)
            ->and(User::findOrFail($target->id)->is_active)->toBeTrue();
    } finally {
        purgeCommittedUsers([$admin->id, $target->id]);
    }
});

it('serialises two owners demoting each other so the last owner survives', function () {
    $first = User::factory()->owner()->create();
    $second = User::factory()->owner()->create();
    DB::commit();

    $peer = peerConnection();

    try {
        failFastOnLocks();

        // İstek 1 (ikinci bağlantı): `second` hesabını düşürmeye başlar ve işlemi açık tutar.
        $peer->beginTransaction();
        $peer->table('users')->where('id', $second->id)->lockForUpdate()->first();
        $peer->table('users')->where('id', $second->id)->update(['role' => UserRole::Viewer->value]);

        // İstek 2: `second` adına `first` düşürülmek istenir; "kalan Sahip" satırı kilitli olduğundan beklemek zorundadır.
        $this->actingAs($second);
        expect(fn () => app(UserAdministration::class)->changeRole(User::findOrFail($first->id), UserRole::Viewer))
            ->toThrow(QueryException::class, 'Lock wait timeout');

        $peer->commit();

        // İstek 1 kesinleşti: `first` artık son Sahip'tir; ikinci istek reddedilir.
        expect(fn () => app(UserAdministration::class)->changeRole(User::findOrFail($first->id), UserRole::Viewer))
            ->toThrow(AuthorizationException::class)
            ->and(User::findOrFail($first->id)->role)->toBe(UserRole::Owner);
    } finally {
        if ($peer->transactionLevel() > 0) {
            $peer->rollBack();
        }

        purgeCommittedUsers([$first->id, $second->id]);
    }
});
