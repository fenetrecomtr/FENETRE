<?php

use App\Enums\Comms\MessageChannel;
use App\Enums\Comms\NotificationEvent;
use App\Filament\Resources\Comms\Templates\CommsTemplateResource;
use App\Filament\Resources\Comms\Templates\Pages\EditCommsTemplate;
use App\Filament\Resources\Comms\Templates\Pages\ListCommsTemplates;
use App\Filament\Resources\Comms\Templates\RelationManagers\VersionsRelationManager;
use App\Models\Comms\CommsTemplate;
use App\Models\Comms\OutboundMessage;
use App\Models\User;
use App\Services\Comms\Panel\TemplatePreviewer;
use Database\Seeders\Comms\CommsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Queue;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(CommsSeeder::class);
});

/** Seçilen olay + kanalın tohumlanmış şablonu. */
function commsTemplate(NotificationEvent $event, MessageChannel $channel = MessageChannel::Mail): CommsTemplate
{
    return CommsTemplate::query()->forEvent($event, $channel)->firstOrFail();
}

function editTemplate(CommsTemplate $template): Testable
{
    return Livewire::test(EditCommsTemplate::class, ['record' => $template->getRouteKey()]);
}

it('lists templates for a user with the view permission', function () {
    $this->actingAs(User::factory()->support()->create());

    Livewire::test(ListCommsTemplates::class)
        ->assertSuccessful()
        ->assertCanSeeTableRecords(CommsTemplate::query()->orderBy('event')->limit(3)->get());
});

it('denies the template list without the view permission', function () {
    $this->actingAs(User::factory()->viewer()->create());

    $this->get(CommsTemplateResource::getUrl('index'))->assertForbidden();
});

it('offers neither creation nor deletion, even to the owner', function () {
    $this->actingAs(User::factory()->owner()->create());

    expect(CommsTemplateResource::canCreate())->toBeFalse()
        ->and(CommsTemplateResource::canDeleteAny())->toBeFalse()
        ->and(CommsTemplateResource::canDelete(commsTemplate(NotificationEvent::LicenseExpiring)))->toBeFalse();
});

it('saves a template as a new version and records the history', function () {
    $this->actingAs(User::factory()->admin()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    editTemplate($template)
        ->fillForm(['body' => ['tr' => 'Sürüm {{ release.version }} yayında.']])
        ->call('save')
        ->assertHasNoFormErrors();

    $template->refresh();

    expect($template->version)->toBe(2)
        ->and($template->customized_at)->not->toBeNull()
        ->and($template->getTranslation('body', 'tr'))->toBe('Sürüm {{ release.version }} yayında.')
        ->and($template->versions()->pluck('change_note')->all())->toContain('edit');
});

it('rejects variables that are not whitelisted for the event', function () {
    $this->actingAs(User::factory()->admin()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    editTemplate($template)
        ->fillForm(['body' => ['tr' => 'Gizli: {{ secret.token }}']])
        ->call('save')
        ->assertHasFormErrors(['body.tr']);

    expect($template->refresh()->version)->toBe(1);
});

it('requires the source language body', function () {
    $this->actingAs(User::factory()->admin()->create());

    editTemplate(commsTemplate(NotificationEvent::ReleasePublished))
        ->fillForm(['body' => ['tr' => '']])
        ->call('save')
        ->assertHasFormErrors(['body.tr' => 'required']);
});

it('rejects a stale save when someone else changed the template meanwhile', function () {
    $this->actingAs(User::factory()->admin()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    $page = editTemplate($template);
    $template->forceFill(['version' => 5])->save();

    $page->fillForm(['body' => ['tr' => 'Eski ekrandan kayıt']])->call('save');

    expect($template->refresh()->getTranslation('body', 'tr'))->not->toBe('Eski ekrandan kayıt');
});

it('lets an editor change product templates but not security templates', function () {
    $this->actingAs(User::factory()->editor()->create());

    $product = commsTemplate(NotificationEvent::ReleasePublished);
    $security = commsTemplate(NotificationEvent::UserMfaReset);

    $this->get(CommsTemplateResource::getUrl('edit', ['record' => $product]))->assertSuccessful();
    $this->get(CommsTemplateResource::getUrl('edit', ['record' => $security]))->assertForbidden();

    editTemplate($product)
        ->fillForm(['body' => ['tr' => 'Editör düzenlemesi {{ release.version }}']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->refresh()->version)->toBe(2);
});

it('hides test sending and resetting from users without those permissions', function () {
    $this->actingAs(User::factory()->editor()->create());

    editTemplate(commsTemplate(NotificationEvent::ReleasePublished))
        ->assertActionVisible('preview')
        ->assertActionHidden('testSend')
        ->assertActionHidden('reset');
});

it('renders the preview inside a script-less sandbox and strips unsafe content', function () {
    $this->actingAs(User::factory()->owner()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);
    $template->setTranslation('body', 'en', "<script>alert(1)</script>\n\n**kalın** [bağlantı](javascript:alert(1)) <img src=x onerror=alert(2)>")->save();

    $rendered = app(TemplatePreviewer::class)->render($template->refresh(), 'en');

    expect($rendered->html)->not->toContain('<script')
        ->and($rendered->html)->not->toContain('javascript:')
        ->and($rendered->html)->not->toContain('onerror')
        ->and($rendered->html)->toContain('<strong>');

    editTemplate($template)->mountAction('preview')->assertActionMounted('preview');

    $html = view('filament.comms.template-preview', ['rendered' => $rendered, 'channel' => MessageChannel::Mail, 'active' => true])->render();

    expect($html)->toContain('sandbox=""')->and($html)->not->toContain('allow-scripts');
});

it('escapes sample values instead of executing markup', function () {
    $this->actingAs(User::factory()->owner()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);
    $template->setTranslation('subject', 'en', '{{ release.version }}')->save();

    $rendered = app(TemplatePreviewer::class)->render($template->refresh(), 'en');

    expect($rendered->subject)->toBe('[release.version]');
});

it('sends a test message to the acting user only, flagged as a test, after sudo confirmation', function () {
    Queue::fake();
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    // Parola doğrulaması olmadan gönderim yapılmaz.
    editTemplate($template)->callAction('testSend', ['locale' => 'en', 'sudo_password' => 'yanlis']);
    expect(OutboundMessage::query()->count())->toBe(0);

    withSudo();
    editTemplate($template)->callAction('testSend', ['locale' => 'en']);

    $message = OutboundMessage::query()->sole();

    expect($message->is_test)->toBeTrue()
        ->and($message->triggered_by)->toBe($owner->getKey())
        ->and($message->recipient_encrypted)->toBe($owner->email)
        ->and($message->locale)->toBe('en');
});

it('limits test sending per user per hour', function () {
    Queue::fake();
    $this->actingAs(User::factory()->owner()->create());
    withSudo();
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    foreach (range(1, 6) as $ignored) {
        editTemplate($template)->callAction('testSend', ['locale' => 'en']);
    }

    expect(OutboundMessage::query()->count())->toBe(5);
});

it('requires a valid phone number for SMS test sends', function () {
    Queue::fake();
    $this->actingAs(User::factory()->owner()->create());
    withSudo();
    $sms = CommsTemplate::query()->where('channel', MessageChannel::Sms->value)->firstOrFail();

    editTemplate($sms)->callAction('testSend', ['locale' => 'tr', 'phone' => 'abc']);
    expect(OutboundMessage::query()->count())->toBe(0);

    config(['comms.sms.test_numbers' => ['+905321112233']]);
    editTemplate($sms)->callAction('testSend', ['locale' => 'tr', 'phone' => '+905321112233']);
    expect(OutboundMessage::query()->sole()->recipient_encrypted)->toBe('+905321112233');
});

it('refuses SMS test sends to numbers outside the allowlist', function () {
    Queue::fake();
    $this->actingAs(User::factory()->owner()->create());
    withSudo();
    $sms = CommsTemplate::query()->where('channel', MessageChannel::Sms->value)->firstOrFail();

    // Liste boşken SMS testi kapalıdır; listedeki başka bir numara da yabancı numaraya yol açmaz.
    editTemplate($sms)->callAction('testSend', ['locale' => 'tr', 'phone' => '+905321112233']);
    config(['comms.sms.test_numbers' => ['+905320000000']]);
    editTemplate($sms)->callAction('testSend', ['locale' => 'tr', 'phone' => '+4915112345678']);

    expect(OutboundMessage::query()->count())->toBe(0);
});

it('resets a customized template to its default as a new version, after sudo', function () {
    $this->actingAs(User::factory()->admin()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);

    editTemplate($template)->assertActionHidden('reset');

    editTemplate($template)->fillForm(['body' => ['tr' => 'Özel metin {{ release.version }}']])->call('save');
    expect($template->refresh()->isDefault())->toBeFalse();

    withSudo();
    editTemplate($template)->callAction('reset');

    expect($template->refresh()->isDefault())->toBeTrue()
        ->and($template->version)->toBe(3)
        ->and($template->getTranslation('body', 'tr'))->not->toBe('Özel metin {{ release.version }}');
});

it('restores an earlier version as a new version without touching the history', function () {
    $this->actingAs(User::factory()->admin()->create());
    $template = commsTemplate(NotificationEvent::ReleasePublished);
    $original = $template->getTranslation('body', 'tr');

    editTemplate($template)->fillForm(['body' => ['tr' => 'Değişti {{ release.version }}']])->call('save');
    $first = $template->versions()->where('version', 1)->firstOrFail();

    Livewire::test(VersionsRelationManager::class, ['ownerRecord' => $template->refresh(), 'pageClass' => EditCommsTemplate::class])
        ->callAction(TestAction::make('restore')->table($first->getKey()));

    $template->refresh();

    expect($template->version)->toBe(3)
        ->and($template->getTranslation('body', 'tr'))->toBe($original)
        ->and($template->versions()->count())->toBe(3)
        ->and($template->versions()->where('version', 1)->exists())->toBeTrue();
});
