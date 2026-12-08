<?php

use App\Enums\Support\CannedResponseScope;
use App\Enums\Support\TicketStatus;
use App\Models\Support\AssignmentRule;
use App\Models\Support\BlockedSender;
use App\Models\Support\CannedResponse;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportHoliday;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Rol => yetenek => beklenen sonuç. Sahip her şeyi yapabilir (kayıt durumu değişmezleri hariç). */
function roleUser(string $role): User
{
    return User::factory()->{$role}()->create();
}

it('grants ticket abilities by role', function (string $role, array $expected) {
    $user = roleUser($role);
    $open = Ticket::factory()->create();

    foreach ($expected as $ability => $allowed) {
        $subject = in_array($ability, ['viewAny', 'create', 'export'], true) ? Ticket::class : $open;

        expect(Gate::forUser($user)->allows($ability, $subject))->toBe($allowed, "{$role}: {$ability}");
    }
})->with([
    'owner' => ['owner', ['viewAny' => true, 'view' => true, 'create' => true, 'update' => true, 'assign' => true, 'merge' => true, 'export' => true, 'anonymize' => true, 'forceDelete' => false]],
    'admin' => ['admin', ['viewAny' => true, 'view' => true, 'create' => true, 'update' => true, 'assign' => true, 'merge' => true, 'export' => true, 'anonymize' => true, 'forceDelete' => false]],
    'support' => ['support', ['viewAny' => true, 'view' => true, 'create' => true, 'update' => true, 'assign' => true, 'merge' => true, 'export' => true, 'anonymize' => false, 'forceDelete' => false]],
    'viewer' => ['viewer', ['viewAny' => true, 'view' => true, 'create' => false, 'update' => false, 'assign' => false, 'merge' => false, 'export' => false, 'anonymize' => false, 'forceDelete' => false]],
    'editor' => ['editor', ['viewAny' => false, 'view' => false, 'create' => false, 'update' => false, 'assign' => false, 'merge' => false, 'export' => false, 'anonymize' => false, 'forceDelete' => false]],
]);

it('lets tickets be deleted only when spam or closed, and restored only when trashed', function () {
    $support = roleUser('support');
    $owner = roleUser('owner');

    $open = Ticket::factory()->create();
    $spam = Ticket::factory()->spam()->create();
    $closed = Ticket::factory()->status(TicketStatus::Closed)->create();

    foreach ([$support, $owner] as $user) {
        expect(Gate::forUser($user)->allows('delete', $open))->toBeFalse()
            ->and(Gate::forUser($user)->allows('delete', $spam))->toBeTrue()
            ->and(Gate::forUser($user)->allows('delete', $closed))->toBeTrue()
            ->and(Gate::forUser($user)->allows('restore', $spam))->toBeFalse();
    }

    $spam->delete();
    expect(Gate::forUser($support)->allows('restore', $spam))->toBeTrue()
        ->and(Gate::forUser(roleUser('viewer'))->allows('restore', $spam))->toBeFalse();
});

it('denies everything to inactive users', function () {
    $user = User::factory()->support()->inactive()->create();

    expect(Gate::forUser($user)->allows('viewAny', Ticket::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('update', Ticket::factory()->create()))->toBeFalse();
});

it('limits configuration resources to managers and keeps support read-only', function (string $model, string $factoryState) {
    $record = match ($model) {
        SupportQueue::class => SupportQueue::factory()->create(),
        SupportSlaPolicy::class => SupportSlaPolicy::factory()->create(),
        SupportTag::class => SupportTag::query()->create(['name' => 'x']),
        SupportCategory::class => SupportCategory::query()->create(['name' => ['tr' => 'K'], 'slug' => 'k']),
        SupportHoliday::class => SupportHoliday::query()->create(['name' => ['tr' => 'T'], 'date' => '2026-01-01']),
        AssignmentRule::class => AssignmentRule::query()->create(['name' => 'r', 'event' => 'created', 'conditions' => [], 'actions' => [['type' => 'mark_spam']]]),
    };

    $manager = roleUser('admin');
    $support = roleUser('support');
    $editor = roleUser('editor');

    expect(Gate::forUser($manager)->allows('update', $record))->toBeTrue()
        ->and(Gate::forUser($support)->allows('update', $record))->toBeFalse()
        ->and(Gate::forUser($support)->allows('create', $model))->toBeFalse()
        ->and(Gate::forUser($editor)->allows('viewAny', $model))->toBeFalse();
})->with([
    'queue' => [SupportQueue::class, ''],
    'sla policy' => [SupportSlaPolicy::class, ''],
    'tag' => [SupportTag::class, ''],
    'category' => [SupportCategory::class, ''],
    'holiday' => [SupportHoliday::class, ''],
    'rule' => [AssignmentRule::class, ''],
]);

it('lets support read queues, SLA policies and rules', function () {
    $support = roleUser('support');

    expect(Gate::forUser($support)->allows('viewAny', SupportQueue::class))->toBeTrue()
        ->and(Gate::forUser($support)->allows('viewAny', SupportSlaPolicy::class))->toBeTrue()
        ->and(Gate::forUser($support)->allows('viewAny', AssignmentRule::class))->toBeTrue()
        ->and(Gate::forUser($support)->allows('viewAny', BlockedSender::class))->toBeFalse()
        ->and(Gate::forUser(roleUser('viewer'))->allows('viewAny', SupportQueue::class))->toBeTrue();
});

it('protects default and populated queues and the default SLA policy from deletion', function () {
    $admin = roleUser('admin');
    $default = SupportQueue::factory()->default()->create();
    $used = SupportQueue::factory()->create();
    Ticket::factory()->create(['queue_id' => $used->getKey()]);
    $empty = SupportQueue::factory()->create();
    $defaultPolicy = SupportSlaPolicy::factory()->default()->create();

    expect(Gate::forUser($admin)->allows('delete', $default))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $used))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('delete', $empty))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('delete', $defaultPolicy))->toBeFalse()
        ->and(fn () => $default->delete())->toThrow(DomainException::class);
});

it('scopes canned responses: shared by permission, personal by owner', function () {
    $support = roleUser('support');
    $other = roleUser('support');
    $admin = roleUser('admin');
    $viewer = roleUser('viewer');

    $shared = CannedResponse::query()->create(['title' => ['tr' => 'Selam'], 'body' => ['tr' => 'Merhaba'], 'scope' => CannedResponseScope::Shared]);
    $personal = CannedResponse::query()->create(['title' => ['tr' => 'Benim'], 'body' => ['tr' => 'x'], 'scope' => CannedResponseScope::Personal, 'owner_id' => $support->getKey()]);

    expect(Gate::forUser($support)->allows('view', $shared))->toBeTrue()
        ->and(Gate::forUser($support)->allows('update', $shared))->toBeTrue() // Destek rolü support_canned.manage sahibidir
        ->and(Gate::forUser($viewer)->allows('view', $shared))->toBeFalse()
        ->and(Gate::forUser($support)->allows('update', $personal))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $personal))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('view', $personal))->toBeFalse()
        // Sahip geçişi (Gate::before) genel kuraldır; kişisel yanıtta da geçerlidir.
        ->and(Gate::forUser(roleUser('owner'))->allows('update', $personal))->toBeTrue();
});

it('keeps the blocklist behind its manage permission', function () {
    $entry = BlockedSender::query()->create(['type' => 'email', 'value' => 'bad@example.com']);

    expect(Gate::forUser(roleUser('admin'))->allows('viewAny', BlockedSender::class))->toBeTrue()
        ->and(Gate::forUser(roleUser('support'))->allows('viewAny', BlockedSender::class))->toBeFalse()
        ->and(Gate::forUser(roleUser('support'))->allows('delete', $entry))->toBeFalse();
});

it('enforces category depth and slug-less tag normalization', function () {
    $parent = SupportCategory::query()->create(['name' => ['tr' => 'A'], 'slug' => 'a']);
    $child = SupportCategory::query()->create(['name' => ['tr' => 'B'], 'slug' => 'b', 'parent_id' => $parent->getKey()]);

    expect(fn () => SupportCategory::query()->create(['name' => ['tr' => 'C'], 'slug' => 'c', 'parent_id' => $child->getKey()]))->toThrow(DomainException::class);
    expect(SupportTag::query()->create(['name' => '  VIP '])->name)->toBe('vip');
});
