<?php

use App\Enums\Support\CannedResponseScope;
use App\Enums\Support\TicketPriority;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\SupportRelationManager;
use App\Filament\Resources\Support\AssignmentRules\Pages\CreateAssignmentRule;
use App\Filament\Resources\Support\AssignmentRules\Pages\EditAssignmentRule;
use App\Filament\Resources\Support\AssignmentRules\Pages\ListAssignmentRules;
use App\Filament\Resources\Support\BlockedSenders\Pages\ManageBlockedSenders;
use App\Filament\Resources\Support\CannedResponses\Pages\CreateCannedResponse;
use App\Filament\Resources\Support\CannedResponses\Pages\ListCannedResponses;
use App\Filament\Resources\Support\Categories\Pages\ManageSupportCategories;
use App\Filament\Resources\Support\CsatResponses\Pages\ListCsatResponses;
use App\Filament\Resources\Support\Holidays\Pages\ManageSupportHolidays;
use App\Filament\Resources\Support\Mailboxes\Pages\CreateSupportMailbox;
use App\Filament\Resources\Support\Mailboxes\Pages\EditSupportMailbox;
use App\Filament\Resources\Support\Mailboxes\Pages\ListSupportMailboxes;
use App\Filament\Resources\Support\Queues\Pages\CreateSupportQueue;
use App\Filament\Resources\Support\Queues\Pages\EditSupportQueue;
use App\Filament\Resources\Support\Queues\Pages\ListSupportQueues;
use App\Filament\Resources\Support\Queues\RelationManagers\MembersRelationManager;
use App\Filament\Resources\Support\SlaPolicies\Pages\CreateSupportSlaPolicy;
use App\Filament\Resources\Support\Tags\Pages\ManageSupportTags;
use App\Models\Customer;
use App\Models\Support\AssignmentRule;
use App\Models\Support\BlockedSender;
use App\Models\Support\CannedResponse;
use App\Models\Support\CsatResponse;
use App\Models\Support\SupportCategory;
use App\Models\Support\SupportHoliday;
use App\Models\Support\SupportMailbox;
use App\Models\Support\SupportQueue;
use App\Models\Support\SupportSlaPolicy;
use App\Models\Support\SupportTag;
use App\Models\Support\Ticket;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
    $this->actingAs($this->owner);
});

it('creates a queue with translated names and edits it back with all locales loaded', function () {
    Livewire::test(CreateSupportQueue::class)
        ->fillForm([
            'name' => ['tr' => 'Teknik', 'en' => 'Technical', 'de' => 'Technik', 'fr' => 'Technique', 'nl' => 'Technisch'],
            'slug' => 'technical',
            'assignment_strategy' => 'round_robin',
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $queue = SupportQueue::query()->where('slug', 'technical')->sole();
    expect($queue->getTranslation('name', 'de'))->toBe('Technik')
        ->and($queue->is_default)->toBeFalse();

    Livewire::test(EditSupportQueue::class, ['record' => $queue->getRouteKey()])
        ->assertFormSet(['name.fr' => 'Technique', 'slug' => 'technical']);
});

it('validates queue slugs', function () {
    SupportQueue::factory()->create(['slug' => 'taken']);

    Livewire::test(CreateSupportQueue::class)
        ->fillForm(['name' => ['tr' => 'X'], 'slug' => 'Bad Slug'])
        ->call('create')
        ->assertHasFormErrors(['slug']);

    Livewire::test(CreateSupportQueue::class)
        ->fillForm(['name' => ['tr' => 'X'], 'slug' => 'taken'])
        ->call('create')
        ->assertHasFormErrors(['slug']);
});

it('protects the default queue and queues with tickets from deletion', function () {
    $default = SupportQueue::factory()->default()->create();
    $used = SupportQueue::factory()->create();
    Ticket::factory()->create(['queue_id' => $used->getKey()]);
    $free = SupportQueue::factory()->create();

    Livewire::test(ListSupportQueues::class)
        ->assertTableActionHidden('delete', $default)
        ->assertTableActionHidden('delete', $used)
        ->assertTableActionVisible('delete', $free);
});

it('adds queue members only from roles that can handle tickets', function () {
    $queue = SupportQueue::factory()->create();
    $agent = User::factory()->support()->create();
    $editor = User::factory()->editor()->create();

    $component = Livewire::test(MembersRelationManager::class, ['ownerRecord' => $queue, 'pageClass' => EditSupportQueue::class]);

    $component->callAction(
        TestAction::make('addMember')->table(),
        ['recordId' => $agent->getKey(), 'is_available' => true, 'max_open_tickets' => 5],
    )->assertHasNoFormErrors();

    expect($queue->members()->whereKey($agent->getKey())->first()->pivot->max_open_tickets)->toBe(5);

    // Bilet yönetemeyen rol (editör) seçenek listesinde yoktur; doğrudan gönderilse bile reddedilir.
    $component->callAction(TestAction::make('addMember')->table(), ['recordId' => $editor->getKey(), 'is_available' => true])
        ->assertHasActionErrors(['recordId']);

    expect($queue->members()->whereKey($editor->getKey())->exists())->toBeFalse();
});

it('keeps queue management read only for the support role', function () {
    $this->actingAs(User::factory()->support()->create());
    $queue = SupportQueue::factory()->create();

    Livewire::test(ListSupportQueues::class)->assertSuccessful()->assertActionHidden('create')->assertTableActionHidden('edit', $queue);
    Livewire::test(CreateSupportQueue::class)->assertForbidden();
});

it('manages categories with a two-level tree', function () {
    Livewire::test(ManageSupportCategories::class)
        ->callAction('create', ['name' => ['tr' => 'Lisans', 'en' => 'Licensing'], 'slug' => 'licensing', 'is_active' => true, 'sort' => 1])
        ->assertHasNoActionErrors();

    $root = SupportCategory::query()->where('slug', 'licensing')->sole();

    Livewire::test(ManageSupportCategories::class)
        ->callAction('create', ['name' => ['tr' => 'Etkinleştirme'], 'slug' => 'activation', 'parent_id' => $root->getKey(), 'default_priority' => 'high', 'is_active' => true, 'sort' => 2])
        ->assertHasNoActionErrors();

    $child = SupportCategory::query()->where('slug', 'activation')->sole();
    expect($child->parent_id)->toBe($root->getKey())
        ->and($child->default_priority)->toBe(TicketPriority::High);
});

it('manages tags and blocked senders', function () {
    Livewire::test(ManageSupportTags::class)->callAction('create', ['name' => 'Billing'])->assertHasNoActionErrors();
    expect(SupportTag::query()->where('name', 'billing')->exists())->toBeTrue();

    Livewire::test(ManageBlockedSenders::class)
        ->callAction('create', ['type' => 'domain', 'value' => 'SPAM.Example', 'reason' => 'abuse'])
        ->assertHasNoActionErrors();
    expect(BlockedSender::query()->where('value', 'spam.example')->exists())->toBeTrue();
});

it('creates a holiday and rejects duplicates for the same date', function () {
    Livewire::test(ManageSupportHolidays::class)
        ->callAction('create', ['name' => ['tr' => 'Yılbaşı', 'en' => 'New Year'], 'date' => '2027-01-01', 'is_recurring_yearly' => true])
        ->assertHasNoActionErrors();

    expect(SupportHoliday::query()->count())->toBe(1);

    Livewire::test(ManageSupportHolidays::class)
        ->callAction('create', ['name' => ['tr' => 'Tekrar'], 'date' => '2027-01-01'])
        ->assertHasActionErrors(['date']);
});

it('creates an SLA policy with one target per priority', function () {
    $component = Livewire::test(CreateSupportSlaPolicy::class);
    $targets = collect(TicketPriority::cases())->map(fn (TicketPriority $priority): array => [
        'priority' => $priority->value, 'first_response_minutes' => 60, 'resolution_minutes' => 480,
    ])->all();

    $component->fillForm(['name' => 'Standard', 'warning_percent' => 80, 'use_business_hours' => true, 'is_active' => true, 'targets' => $targets])->call('create')->assertHasNoFormErrors();

    $policy = SupportSlaPolicy::query()->where('name', 'Standard')->sole();
    expect($policy->targets)->toHaveCount(4);
});

it('rejects an SLA target whose resolution is shorter than the first response', function () {
    $targets = collect(TicketPriority::cases())->map(fn (TicketPriority $priority): array => [
        'priority' => $priority->value, 'first_response_minutes' => 600, 'resolution_minutes' => 30,
    ])->all();

    $component = Livewire::test(CreateSupportSlaPolicy::class)
        ->fillForm(['name' => 'Broken', 'warning_percent' => 80, 'targets' => $targets])
        ->call('create');

    // Hata, hedef satırının çözüm süresi alanına bağlanır (yalnızca herhangi bir hata değil).
    $uuids = array_keys($component->get('data.targets'));
    $component->assertHasFormErrors(['targets.'.$uuids[0].'.resolution_minutes' => 'gte']);

    expect(SupportSlaPolicy::query()->where('name', 'Broken')->exists())->toBeFalse();
});

it('shows personal canned responses only to their owner', function () {
    $agent = User::factory()->support()->create();
    $other = User::factory()->support()->create();

    CannedResponse::create(['title' => ['tr' => 'Ortak'], 'body' => ['tr' => 'Merhaba'], 'scope' => 'shared', 'is_active' => true]);
    $mine = CannedResponse::create(['title' => ['tr' => 'Benim'], 'body' => ['tr' => 'Selam'], 'scope' => 'personal', 'owner_id' => $agent->getKey(), 'is_active' => true]);
    $theirs = CannedResponse::create(['title' => ['tr' => 'Onun'], 'body' => ['tr' => 'Hey'], 'scope' => 'personal', 'owner_id' => $other->getKey(), 'is_active' => true]);

    foreach ([$agent, $this->owner] as $viewer) {
        $this->actingAs($viewer);
        $visible = Livewire::test(ListCannedResponses::class)->instance()->getTableRecords()->pluck('id')->all();

        expect($visible)->not->toContain($theirs->getKey());
    }

    $this->actingAs($agent);
    expect(Livewire::test(ListCannedResponses::class)->instance()->getTableRecords()->pluck('id')->all())->toContain($mine->getKey());
});

it('denies canned response creation to roles without the permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    // Salt Okunur rolü hazır yanıt oluşturamaz.
    Livewire::test(CreateCannedResponse::class)->assertForbidden();
});

it('stores a shared canned response without an owner when the creator can manage shared responses', function () {
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(CreateCannedResponse::class)
        ->fillForm(['title' => ['tr' => 'Teşekkür'], 'body' => ['tr' => 'Merhaba {{requester_name}}'], 'scope' => 'shared', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $response = CannedResponse::query()->latest('id')->first();
    expect($response->scope)->toBe(CannedResponseScope::Shared)
        ->and($response->owner_id)->toBeNull();
});

it('creates a personal canned response owned by the creator', function () {
    $agent = User::factory()->support()->create();
    $this->actingAs($agent);

    Livewire::test(CreateCannedResponse::class)
        ->fillForm(['title' => ['tr' => 'Kişisel'], 'body' => ['tr' => 'Selam'], 'scope' => 'personal', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $response = CannedResponse::query()->latest('id')->first();
    expect($response->scope)->toBe(CannedResponseScope::Personal)
        ->and($response->owner_id)->toBe($agent->getKey());
});

it('stores assignment rules from form rows and rejects invalid definitions', function () {
    Livewire::test(CreateAssignmentRule::class)
        ->fillForm([
            'name' => 'Billing routing',
            'event' => 'created',
            'is_active' => true,
            'condition_rows' => [['field' => 'subject', 'operator' => 'contains', 'value' => 'invoice']],
            'action_rows' => [['type' => 'set_priority', 'priority' => 'high'], ['type' => 'add_tags', 'tags' => ['billing']]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $rule = AssignmentRule::query()->where('name', 'Billing routing')->sole();
    expect($rule->conditions)->toEqual([['field' => 'subject', 'operator' => 'contains', 'value' => 'invoice']])
        ->and($rule->actions)->toEqual([['type' => 'set_priority', 'value' => 'high'], ['type' => 'add_tags', 'value' => ['billing']]])
        ->and($rule->position)->toBe(1);

    $rows = Livewire::test(EditAssignmentRule::class, ['record' => $rule->getRouteKey()])->get('data.condition_rows');
    expect(collect($rows)->first()['value'])->toBe('invoice');

    // Metin alanında dizi işleci: doğrulayıcı reddeder, kural kaydedilmez.
    Livewire::test(CreateAssignmentRule::class)
        ->fillForm([
            'name' => 'Broken',
            'event' => 'created',
            'condition_rows' => [['field' => 'priority', 'operator' => 'contains', 'value' => 'x']],
            'action_rows' => [['type' => 'mark_spam']],
        ])
        ->call('create')
        ->assertNotified(__('support_panel.rules.invalid'));

    expect(AssignmentRule::query()->where('name', 'Broken')->exists())->toBeFalse();
});

it('dry-runs rules without side effects', function () {
    AssignmentRule::create([
        'name' => 'Spam words', 'event' => 'created', 'position' => 1, 'is_active' => true, 'stop_on_match' => false,
        'conditions' => [['field' => 'subject', 'operator' => 'contains', 'value' => 'invoice']],
        'actions' => [['type' => 'set_priority', 'value' => 'high']],
    ]);

    Livewire::test(ListAssignmentRules::class)
        ->callAction('dryRun', ['event' => 'created', 'subject' => 'Invoice question', 'requester_email' => 'a@b.test', 'channel' => 'email', 'priority' => 'normal', 'type' => 'question', 'body' => ''])
        ->assertNotified(trans_choice('support_panel.rules.dry_run_matched', 1));

    expect(Ticket::query()->count())->toBe(0);
});

it('requires sudo to create a mailbox, generates the secret server side and never shows it afterwards', function () {
    $queue = SupportQueue::factory()->create();
    $payload = ['name' => 'Support inbox', 'address' => 'help@example.test', 'queue_id' => $queue->getKey(), 'driver' => 'webhook', 'provider' => 'generic', 'is_active' => true];

    Livewire::test(CreateSupportMailbox::class)->fillForm($payload + ['sudo_password' => 'wrong'])->call('create');
    expect(SupportMailbox::query()->count())->toBe(0);

    withSudo();
    Livewire::test(CreateSupportMailbox::class)->fillForm($payload)->call('create')->assertHasNoFormErrors();

    $mailbox = SupportMailbox::query()->sole();
    expect($mailbox->webhook_secret)->toHaveLength(48)
        ->and($mailbox->makeVisible('webhook_secret')->getRawOriginal('webhook_secret'))->not->toBe($mailbox->webhook_secret);

    $html = Livewire::test(EditSupportMailbox::class, ['record' => $mailbox->getRouteKey()])->html();
    expect($html)->not->toContain($mailbox->webhook_secret);
});

it('hides mailboxes entirely from roles without the mailbox permission', function () {
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(ListSupportMailboxes::class)->assertForbidden();
});

it('lists only answered CSAT surveys', function () {
    $ticket = Ticket::factory()->create();
    $answered = CsatResponse::query()->forceCreate(['ticket_id' => $ticket->getKey(), 'cycle' => 1, 'token_hash' => str_repeat('a', 64), 'sent_at' => now(), 'expires_at' => now()->addDay(), 'responded_at' => now(), 'rating' => 5, 'comment' => 'Great']);
    $pending = CsatResponse::query()->forceCreate(['ticket_id' => $ticket->getKey(), 'cycle' => 2, 'token_hash' => str_repeat('b', 64), 'sent_at' => now(), 'expires_at' => now()->addDay()]);

    Livewire::test(ListCsatResponses::class)->assertCanSeeTableRecords([$answered])->assertCanNotSeeTableRecords([$pending]);
});

it('shows a Support tab with the customer tickets on the customer page', function () {
    $customer = Customer::create(['type' => 'organization', 'name' => 'Acme', 'locale' => 'en']);
    $mine = Ticket::factory()->create(['customer_id' => $customer->getKey()]);
    $other = Ticket::factory()->create();

    expect(CustomerResource::getRelations())->toContain(SupportRelationManager::class);

    Livewire::test(SupportRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
        ->assertSuccessful()
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other]);

    $this->actingAs(User::factory()->editor()->create());
    expect(SupportRelationManager::canViewForRecord($customer, ViewCustomer::class))->toBeFalse();
});

it('validates blocked sender values against their type and rejects duplicates', function () {
    BlockedSender::query()->create(['type' => 'email', 'value' => 'abuse@example.com']);

    Livewire::test(ManageBlockedSenders::class)
        ->callAction('create', ['type' => 'email', 'value' => 'not-an-email'])
        ->assertHasActionErrors(['value']);

    Livewire::test(ManageBlockedSenders::class)
        ->callAction('create', ['type' => 'ip', 'value' => '203.0.113.9'])
        ->assertHasNoActionErrors();

    Livewire::test(ManageBlockedSenders::class)
        ->callAction('create', ['type' => 'email', 'value' => 'abuse@example.com'])
        ->assertHasActionErrors(['value']);
});

it('locks the active toggle of the default queue in the form', function () {
    $queue = SupportQueue::factory()->default()->create();

    Livewire::test(EditSupportQueue::class, ['record' => $queue->getRouteKey()])
        ->assertFormFieldDisabled('is_active');
});

it('limits queue reordering to roles that may manage queues', function () {
    $this->actingAs(User::factory()->support()->create());

    expect(Gate::allows('reorder', SupportQueue::class))->toBeFalse();

    $this->actingAs($this->owner);

    expect(Gate::allows('reorder', SupportQueue::class))->toBeTrue();
});

it('keeps the read-only queue member view from adding members', function () {
    $this->actingAs(User::factory()->support()->create());
    $queue = SupportQueue::factory()->create();

    Livewire::test(MembersRelationManager::class, ['ownerRecord' => $queue, 'pageClass' => EditSupportQueue::class])
        ->assertActionHidden(TestAction::make('addMember')->table());
});
