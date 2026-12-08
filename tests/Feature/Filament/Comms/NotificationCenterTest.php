<?php

use App\Filament\Pages\Comms\NotificationCenter;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Livewire\Livewire;

/** Kullanıcıya Filament bildirim biçiminde bir panel bildirimi yazar. */
function panelNotification(User $user, array $data = []): DatabaseNotification
{
    return DatabaseNotification::query()->create([
        'id' => (string) Str::uuid(),
        'type' => 'test',
        'notifiable_type' => $user->getMorphClass(),
        'notifiable_id' => $user->getKey(),
        'data' => array_replace_recursive([
            'title' => 'Lisans süresi doluyor',
            'body' => 'Bir lisans yakında sona erecek.',
            'viewData' => ['category' => 'account', 'severity' => 'warning'],
            'actions' => [['name' => 'open', 'label' => 'Aç', 'url' => 'https://example.test/lisans']],
        ], $data),
    ]);
}

it('shows only the signed-in user notifications', function () {
    $user = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($user);

    $mine = panelNotification($user);
    $theirs = panelNotification($other);

    Livewire::test(NotificationCenter::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('is open to every role that has the center permission', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get(NotificationCenter::getUrl())->assertSuccessful();
})->with(['viewer', 'support', 'editor', 'admin']);

it('marks a notification read and unread', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $notification = panelNotification($user);

    $page = Livewire::test(NotificationCenter::class);
    $page->callAction(TestAction::make('toggleRead')->table($notification));
    expect($notification->refresh()->read_at)->not->toBeNull();

    $page->callAction(TestAction::make('toggleRead')->table($notification));
    expect($notification->refresh()->read_at)->toBeNull();
});

it('archives without deleting and hides archived items from the inbox', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $notification = panelNotification($user);

    $page = Livewire::test(NotificationCenter::class);
    $page->callAction(TestAction::make('toggleArchive')->table($notification));

    $notification->refresh();
    expect($notification->archived_at)->not->toBeNull()->and($notification->read_at)->not->toBeNull();

    $page->assertCanNotSeeTableRecords([$notification])
        ->filterTable('state', 'archived')
        ->assertCanSeeTableRecords([$notification]);
});

it('marks all unread notifications read for the signed-in user only', function () {
    $user = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($user);

    $mine = panelNotification($user);
    $theirs = panelNotification($other);

    Livewire::test(NotificationCenter::class)->callAction('markAllRead');

    expect($mine->refresh()->read_at)->not->toBeNull()
        ->and($theirs->refresh()->read_at)->toBeNull();
});

it('cannot touch another user notification through bulk actions', function () {
    $user = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($user);

    $theirs = panelNotification($other);

    try {
        Livewire::test(NotificationCenter::class)->callAction(TestAction::make('toggleRead')->table($theirs));
    } catch (Throwable) {
        // Başkasının kaydı sorguda yoktur; istisna ya da sessiz ret beklenir.
    }

    expect($theirs->refresh()->read_at)->toBeNull();
});

it('filters notifications by category and severity', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $account = panelNotification($user);
    $security = panelNotification($user, ['viewData' => ['category' => 'security', 'severity' => 'critical']]);

    Livewire::test(NotificationCenter::class)
        ->filterTable('category', 'security')
        ->assertCanSeeTableRecords([$security])
        ->assertCanNotSeeTableRecords([$account])
        ->removeTableFilter('category')
        ->filterTable('severity', 'warning')
        ->assertCanSeeTableRecords([$account])
        ->assertCanNotSeeTableRecords([$security]);
});

it('opens only http and https action links', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $safe = panelNotification($user);
    $unsafe = panelNotification($user, ['actions' => [['name' => 'open', 'label' => 'Aç', 'url' => 'javascript:alert(1)']]]);

    Livewire::test(NotificationCenter::class)
        ->assertActionVisible(TestAction::make('open')->table($safe))
        ->assertActionHidden(TestAction::make('open')->table($unsafe));
});
