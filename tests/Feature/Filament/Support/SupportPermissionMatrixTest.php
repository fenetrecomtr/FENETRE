<?php

use App\Enums\UserRole;
use App\Filament\Resources\Support\AssignmentRules\AssignmentRuleResource;
use App\Filament\Resources\Support\BlockedSenders\BlockedSenderResource;
use App\Filament\Resources\Support\CannedResponses\CannedResponseResource;
use App\Filament\Resources\Support\Categories\SupportCategoryResource;
use App\Filament\Resources\Support\CsatResponses\CsatResponseResource;
use App\Filament\Resources\Support\Holidays\SupportHolidayResource;
use App\Filament\Resources\Support\Mailboxes\SupportMailboxResource;
use App\Filament\Resources\Support\Queues\SupportQueueResource;
use App\Filament\Resources\Support\SlaPolicies\SupportSlaPolicyResource;
use App\Filament\Resources\Support\Tags\SupportTagResource;
use App\Filament\Resources\Support\Tickets\TicketResource;
use App\Models\User;
use Filament\Resources\Resource;

/**
 * Yetki matrisi: rol x kaynak x (listeleme, oluşturma). Beklentiler planın rol tablosundan
 * (`blueprints/website-support.md` 12.2) gelir; kod değil tablo burada ayrı tutulur.
 *
 * @return array<class-string<resource>, array<string, array{0: bool, 1: bool}>> kaynak => rol => [görür, yönetir]
 */
function supportMatrix(): array
{
    return [
        TicketResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, true], 'viewer' => [true, false]],
        SupportQueueResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
        SupportCategoryResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
        SupportTagResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
        SupportSlaPolicyResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
        SupportHolidayResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
        CannedResponseResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, true], 'viewer' => [false, false]],
        AssignmentRuleResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [false, false]],
        SupportMailboxResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [false, false], 'viewer' => [false, false]],
        BlockedSenderResource::class => ['owner' => [true, true], 'admin' => [true, true], 'editor' => [false, false], 'support' => [false, false], 'viewer' => [false, false]],
        CsatResponseResource::class => ['owner' => [true, false], 'admin' => [true, false], 'editor' => [false, false], 'support' => [true, false], 'viewer' => [true, false]],
    ];
}

it('enforces the support permission matrix on every resource', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    foreach (supportMatrix() as $resource => $roles) {
        [$sees, $manages] = $roles[$role];

        expect($resource::canViewAny())->toBe($sees, "{$role} view {$resource}")
            ->and($resource::canCreate())->toBe($manages, "{$role} create {$resource}");
    }
})->with(array_map(fn (UserRole $role): string => $role->value, UserRole::cases()));

it('keeps the CSAT list read only for everyone including the owner', function () {
    $this->actingAs(User::factory()->owner()->create());

    expect(CsatResponseResource::canCreate())->toBeFalse()
        ->and(CsatResponseResource::canDeleteAny())->toBeFalse();
});

it('hides the support navigation items from roles without access', function () {
    $this->actingAs(User::factory()->editor()->create());

    expect(TicketResource::canAccess())->toBeFalse()
        ->and(SupportMailboxResource::canAccess())->toBeFalse();
});
