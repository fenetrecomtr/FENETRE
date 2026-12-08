<?php

use App\Enums\Support\TicketChannel;
use App\Filament\Resources\Support\Tickets\Pages\ViewTicket;
use App\Models\Cms\Post;
use App\Models\Cms\PostTranslation;
use App\Models\Cms\SiteRoute;
use App\Models\Support\Ticket;
use App\Models\User;
use App\Services\Support\Data\OpenTicketData;
use App\Services\Support\Portal\AccessTokenService;
use App\Services\Support\TicketService;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\Support\SupportTestHelpers;

beforeEach(function () {
    SupportTestHelpers::useOfficeWeek();
    $this->queue = SupportTestHelpers::defaultQueue();
    SupportTestHelpers::recordNotifications();
    $this->owner = User::factory()->owner()->create();
    $this->actingAs($this->owner);
});

function hardeningTicket(array $overrides = []): Ticket
{
    return app(TicketService::class)->open(new OpenTicketData(...[
        'subject' => 'Activation fails',
        'body' => 'The activation fails with an error.',
        'requesterName' => 'Ada Lovelace',
        'requesterEmail' => 'ada@example.com',
        'channel' => TicketChannel::WebForm,
        ...$overrides,
    ]));
}

function hardeningPage(Ticket $ticket)
{
    return Livewire::test(ViewTicket::class, ['record' => $ticket->getRouteKey()]);
}

it('rejects a reply to a trashed ticket even when the composer is hidden', function () {
    $ticket = hardeningTicket();
    app(TicketService::class)->markSpam($ticket);
    app(TicketService::class)->softDelete($ticket->refresh());

    hardeningPage($ticket)
        ->set('reply.mode', 'reply')
        ->set('reply.body', '<p>Hello</p>')
        ->call('submitReply', 'send')
        ->assertForbidden();

    expect($ticket->refresh()->messages()->count())->toBe(1);
});

it('revokes all portal links from the panel', function () {
    $ticket = hardeningTicket();
    $raw = app(AccessTokenService::class)->issueForTicket($ticket);

    hardeningPage($ticket)->callAction('revokeLinks')->assertNotified(__('support_panel.notifications.links_revoked'));

    expect(app(AccessTokenService::class)->verifyForTicket($raw, $ticket))->toBeNull()
        ->and($ticket->accessTokens()->whereNull('revoked_at')->count())->toBe(0);
});

it('hides the anonymize action from roles without the permission and from open tickets', function () {
    $ticket = hardeningTicket();

    hardeningPage($ticket)->assertActionHidden('anonymize');

    app(TicketService::class)->resolve($ticket->refresh());
    app(TicketService::class)->close($ticket->refresh());
    hardeningPage($ticket)->assertActionVisible('anonymize');

    $this->actingAs(User::factory()->support()->create());
    hardeningPage($ticket)->assertActionHidden('anonymize');
});

it('anonymizes a closed ticket after sudo confirmation', function () {
    $ticket = hardeningTicket();
    app(TicketService::class)->resolve($ticket->refresh());
    app(TicketService::class)->close($ticket->refresh());

    hardeningPage($ticket)->callAction('anonymize', ['sudo_password' => 'wrong-password']);
    expect($ticket->refresh()->anonymized_at)->toBeNull();

    withSudo();
    hardeningPage($ticket)->callAction('anonymize', [])->assertNotified(__('support_panel.notifications.anonymized'));

    expect($ticket->refresh()->anonymized_at)->not->toBeNull()->and($ticket->requester_email)->toEndWith('@anonymized.invalid');
});

it('inserts a knowledge-base article into the reply and records the link once', function () {
    $post = Post::factory()->create();
    PostTranslation::factory()->published()->locale('tr')->create(['post_id' => $post->getKey(), 'title' => 'Lisans etkinleştirme rehberi', 'slug' => 'lisans-rehberi']);
    (new SiteRoute)->fill(['locale' => 'tr', 'path' => 'blog/lisans-rehberi', 'routable_type' => $post->getMorphClass(), 'routable_id' => $post->getKey(), 'is_current' => true])->save();
    $ticket = hardeningTicket(['locale' => 'tr']);

    $page = hardeningPage($ticket);
    $page->set('reply.mode', 'reply')->callAction(TestAction::make('addArticle')->schemaComponent('composerActions', schema: 'replyComposer'), ['article_id' => $post->getKey()]);
    $page->callAction(TestAction::make('addArticle')->schemaComponent('composerActions', schema: 'replyComposer'), ['article_id' => $post->getKey()]);

    expect(DB::table('support_ticket_articles')->where('ticket_id', $ticket->getKey())->count())->toBe(1)
        ->and(json_encode($page->get('reply.body'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->toContain('blog/lisans-rehberi')->toContain('Lisans etkinleştirme rehberi');
});
