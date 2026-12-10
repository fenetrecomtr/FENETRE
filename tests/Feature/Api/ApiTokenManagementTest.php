<?php

use App\Auth\Permission;
use App\Filament\Pages\Api\ApiOverview;
use App\Filament\Resources\Api\ApiTokens\ApiTokenResource;
use App\Filament\Resources\Api\ApiTokens\Pages\ManageApiTokens;
use App\Models\Api\PersonalAccessToken;
use App\Models\User;
use App\Services\Api\ApiScope;
use App\Services\Api\TokenService;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

require_once __DIR__.'/ApiTestHelpers.php';

it('issues a token whose raw value is not stored and carries the base scope', function (): void {
    $owner = User::factory()->admin()->create();

    $issued = app(TokenService::class)->issue($owner, 'ci', [ApiScope::CustomersRead->value], 30, ['203.0.113.7']);

    $stored = PersonalAccessToken::query()->findOrFail($issued->token->getKey());
    $rawPart = explode('|', $issued->plainText, 2)[1];

    expect($stored->abilities)->toBe(['api:access', 'customers:read'])
        ->and($stored->token)->toBe(hash('sha256', $rawPart))
        ->and($stored->token)->not->toContain($rawPart)
        ->and($stored->ip_allowlist)->toBe(['203.0.113.7'])
        ->and($stored->expires_at->isSameDay(now()->addDays(30)))->toBeTrue();
});

it('refuses scopes beyond the owner role permission, unknown scopes and over-long lifetimes', function (): void {
    $support = User::factory()->support()->create();
    $service = app(TokenService::class);

    // Editör rolünün lisans okuma izni yoktur: kapsam sahibin iznini aşamaz.
    expect(fn () => $service->issue(User::factory()->editor()->create(), 'x', [ApiScope::LicensesRead->value]))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->issue($support, 'x', ['nope:read']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $service->issue($support, 'x', [], 9999))->toThrow(InvalidArgumentException::class);
});

it('requires an IP allowlist when the setting demands it', function (): void {
    config(['api.require_ip_allowlist' => true]);
    $owner = User::factory()->admin()->create();

    expect(fn () => app(TokenService::class)->issue($owner, 'x', []))->toThrow(InvalidArgumentException::class);

    $issued = app(TokenService::class)->issue($owner, 'x', [], null, ['127.0.0.1']);
    $this->getJson('/api/v1/me', apiHeaders($issued->plainText))->assertOk();

    $open = $issued->token->forceFill(['ip_allowlist' => null]);
    $open->save();
    $this->getJson('/api/v1/me', apiHeaders($issued->plainText))->assertForbidden();
});

it('revokes a token immediately and keeps the audit trail', function (): void {
    $owner = User::factory()->admin()->create();
    $issued = app(TokenService::class)->issue($owner, 'x', []);

    $this->getJson('/api/v1/me', apiHeaders($issued->plainText))->assertOk();

    app(TokenService::class)->revoke($issued->token, $owner);

    $this->getJson('/api/v1/me', apiHeaders($issued->plainText))->assertUnauthorized();
    expect($issued->token->fresh()->revoked_at)->not->toBeNull()->and($issued->token->fresh()->revoked_by)->toBe($owner->getKey());
});

it('renews a token and lets the old one expire after the grace period', function (): void {
    $owner = User::factory()->admin()->create();
    $old = app(TokenService::class)->issue($owner, 'x', [ApiScope::CustomersRead->value]);

    $new = app(TokenService::class)->renew($old->token, $owner);

    expect($new->token->abilities)->toBe($old->token->abilities)
        ->and($old->token->fresh()->expires_at->between(now()->addHours(23), now()->addHours(25)))->toBeTrue();
});

it('creates a token from the panel, shows the raw value once and never again', function (): void {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);
    withSudo();

    Livewire::test(ManageApiTokens::class)
        ->callAction('create', ['name' => 'Deploy', 'days' => 30, 'scopes' => [ApiScope::CustomersRead->value], 'ip_allowlist' => []])
        ->assertHasNoActionErrors()
        ->assertNotified(__('api.tokens.created.title'));

    $token = PersonalAccessToken::query()->where('name', 'Deploy')->sole();

    // Ham değer yalnız kalıcı bildirimdedir; veritabanında yalnız SHA-256 özeti vardır ve tablo ham değeri göstermez.
    expect($token->tokenable_id)->toBe($admin->getKey())
        ->and($token->created_by)->toBe($admin->getKey())
        ->and($token->token)->toHaveLength(64);

    // İkinci çizimde ne ham değer (`<id>|<rastgele>` biçimi) ne de saklanan özet görünür.
    $again = Livewire::test(ManageApiTokens::class)->assertSee('Deploy')->assertDontSee('navigator.clipboard')->assertDontSee($token->token);

    expect(preg_match('/\d+\|[A-Za-z0-9]{30,}/', $again->html()))->toBe(0);
});

it('lists only own tokens for non-owners and all tokens for the owner', function (): void {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    app(TokenService::class)->issue($admin, 'mine', []);
    app(TokenService::class)->issue($other, 'theirs', []);

    $this->actingAs($admin);
    Livewire::test(ManageApiTokens::class)->assertSee('mine')->assertDontSee('theirs');

    $this->actingAs(User::factory()->owner()->create());
    Livewire::test(ManageApiTokens::class)->assertSee('mine')->assertSee('theirs');
});

it('forbids revoking someone else\'s token without revoke_all and requires sudo', function (): void {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $theirs = app(TokenService::class)->issue($other, 'theirs', [])->token;
    $mine = app(TokenService::class)->issue($admin, 'mine', [])->token;

    $this->actingAs($admin);

    // Sudo açılmamışken, yanlış parolayla iptal gerçekleşmez.
    Livewire::test(ManageApiTokens::class)->callTableAction('revoke', $mine, ['sudo_password' => 'wrong']);
    expect($mine->fresh()->revoked_at)->toBeNull();

    withSudo();
    Livewire::test(ManageApiTokens::class)->callTableAction('revoke', $mine);
    expect($mine->fresh()->revoked_at)->not->toBeNull();

    // Başkasının jetonu admin için sorguda bile yoktur.
    Livewire::test(ManageApiTokens::class)->assertCanNotSeeTableRecords([$theirs])->assertCanSeeTableRecords([$mine]);
    expect($theirs->fresh()->revoked_at)->toBeNull();
});

it('denies the resource to roles without token permissions', function (): void {
    $this->actingAs(User::factory()->viewer()->create());

    expect(ApiTokenResource::canViewAny())->toBeFalse()->and(ApiTokenResource::canCreate())->toBeFalse();

    $this->actingAs(User::factory()->owner()->create());

    expect(ApiTokenResource::canViewAny())->toBeTrue();
});

it('forbids creating a token for another user without the permission', function (): void {
    $admin = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $this->actingAs($admin);
    withSudo();

    Livewire::test(ManageApiTokens::class)
        ->callAction('create', ['name' => 'Sneaky', 'owner_id' => $other->getKey(), 'days' => 30, 'scopes' => [ApiScope::CustomersRead->value], 'ip_allowlist' => []]);

    // Başka kullanıcı alanı yetkisiz rol için gizlidir: başkası adına jeton ASLA oluşmaz (oluşursa yalnız kendi adınadır).
    expect(PersonalAccessToken::query()->where('tokenable_id', $other->getKey())->exists())->toBeFalse()
        ->and(PersonalAccessToken::query()->where('name', 'Sneaky')->where('tokenable_id', '!=', $admin->getKey())->exists())->toBeFalse();
});

it('never issues a token for a higher-ranked account even with create_for_others', function (): void {
    $admin = User::factory()->admin()->create();
    $owner = User::factory()->owner()->create();
    $editor = User::factory()->editor()->create();
    $this->actingAs($admin);
    withSudo();
    // Yönetici bu izne bir şekilde sahip olsa bile rütbe sınırı geçerlidir.
    Gate::before(fn (?User $user, string $ability): ?bool => $ability === Permission::ApiTokensCreateForOthers->value ? true : null);

    Livewire::test(ManageApiTokens::class)
        ->callAction('create', ['name' => 'Escalate', 'owner_id' => $owner->getKey(), 'days' => 30, 'scopes' => [ApiScope::CustomersRead->value], 'ip_allowlist' => []]);

    expect(PersonalAccessToken::query()->where('name', 'Escalate')->exists())->toBeFalse();

    Livewire::test(ManageApiTokens::class)
        ->callAction('create', ['name' => 'Downward', 'owner_id' => $editor->getKey(), 'days' => 30, 'scopes' => [ApiScope::CustomersRead->value], 'ip_allowlist' => []]);

    expect(PersonalAccessToken::query()->where('name', 'Downward')->exists())->toBeTrue();
});

it('renders the API overview tables with translated column headings', function (): void {
    $this->actingAs(User::factory()->owner()->create());

    Livewire::test(ApiOverview::class)
        ->assertSuccessful()
        ->assertSee(__('api.overview.columns.scope'))
        ->assertSee(__('api.overview.columns.required_scope'))
        ->assertSee(ApiScope::CustomersRead->value);
});

it('lets the policy decide token visibility and revocation by ownership', function () {
    $service = app(TokenService::class);
    $viewer = User::factory()->admin()->create();
    $other = User::factory()->admin()->create();
    $own = $service->issue($viewer, 'own', [ApiScope::CustomersRead->value])->token;
    $foreign = $service->issue($other, 'foreign', [ApiScope::CustomersRead->value])->token;
    $gate = Gate::forUser($viewer);

    expect($gate->allows('view', $own))->toBe($viewer->hasPermission(Permission::ApiTokensView))
        ->and($gate->allows('view', $foreign))->toBe($viewer->hasPermission(Permission::ApiTokensViewAll))
        ->and($gate->allows('revoke', $own))->toBe($viewer->hasPermission(Permission::ApiTokensRevoke))
        ->and($gate->allows('revoke', $foreign))->toBe($viewer->hasPermission(Permission::ApiTokensRevokeAll));
});
