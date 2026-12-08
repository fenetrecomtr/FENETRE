<?php

use App\Filament\Resources\Ops\Deployments\DeploymentResource;
use App\Filament\Resources\Ops\Deployments\Pages\ListDeployments;
use App\Models\Ops\Deployment;
use App\Models\User;
use App\Services\Ops\Deploy\DeploymentStatus;
use Livewire\Livewire;

function makeDeployment(array $attributes = []): Deployment
{
    return Deployment::query()->create([
        'version' => '1.2.3', 'git_sha' => str_repeat('a', 40), 'status' => DeploymentStatus::Succeeded,
        'release_directory' => '/srv/secret/releases/release-1', 'package_sha256' => str_repeat('b', 64),
        'migrations_ran' => 2, 'started_at' => now(), ...$attributes,
    ]);
}

it('lists deployments read-only without leaking the release directory or package hash', function () {
    $this->actingAs(User::factory()->owner()->create());
    $deployment = makeDeployment();

    $this->get('/admin/system/deployments')->assertOk()->assertDontSee('/srv/secret')->assertDontSee(str_repeat('b', 64));

    Livewire::test(ListDeployments::class)->assertCanSeeTableRecords([$deployment])->assertSee('1.2.3')->assertSee(__('ops_panel.deployments.status.succeeded'));

    expect(DeploymentResource::canCreate())->toBeFalse()
        ->and(DeploymentResource::canEdit($deployment))->toBeFalse()
        ->and(DeploymentResource::canDelete($deployment))->toBeFalse()
        ->and(DeploymentResource::canDeleteAny())->toBeFalse();
});

it('denies the list to roles without the health permission', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create());

    $this->get('/admin/system/deployments')->assertForbidden();
})->with(['editor', 'support', 'viewer']);
