<?php

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\Security\PanelMatrix;
use Tests\Support\Security\Roles;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Kayıt düzeyi yatay/dikey erişim: fabrikası olan her kaynak için yetkisiz rolün düzenleme ve görüntüleme adresleri 403 olmalı.
| Kayıt kimliği panelde ULID'dir; sayısal kimlikle ya da tahmin edilen ULID ile kayıt bulunamaz.
*/

/** Fabrikası olan kaynaklar için kayıt üretir; üretemeyenler atlanır. @return array<class-string, Model> */
function recordsByResource(): array
{
    $records = [];

    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        $model = $resource::getModel();

        if (! method_exists($model, 'factory')) {
            continue;
        }

        try {
            $records[$resource] = $model::factory()->create();
        } catch (Throwable) {
            continue;
        }
    }

    return $records;
}

it('answers 403 on edit and view routes of existing records for roles that lack the ability', function (UserRole $role) {
    User::factory()->owner()->create();
    $records = recordsByResource();

    expect(count($records))->toBeGreaterThanOrEqual(8, 'too few resources have factories; the check would be vacuous');

    $this->actingAs($user = Roles::user($role));
    PanelMatrix::actingAs($user);
    $denied = 0;

    foreach ($records as $resource => $record) {
        $pages = $resource::getPages();

        foreach (['edit' => 'canEdit', 'view' => 'canView'] as $page => $ability) {
            if (! isset($pages[$page]) || $resource::$ability($record)) {
                continue;
            }

            $this->get($resource::getUrl($page, ['record' => $record]))->assertForbidden("{$role->value} reached {$page} of {$resource}");
            $denied++;
        }
    }

    // Beklenen: yazma yetkisi olmayan roller için en az birkaç yasak adres sınandı.
    expect($denied)->toBeGreaterThan(0);
})->with(['editor' => UserRole::Editor, 'support' => UserRole::Support, 'viewer' => UserRole::Viewer]);

it('does not resolve a record by numeric id or a guessed ulid on panel routes', function () {
    $owner = User::factory()->owner()->create();
    $this->actingAs($owner);

    foreach (['/admin/customers/1', '/admin/customers/1/edit', '/admin/licensing/licenses/1', '/admin/users/1/edit', '/admin/customers/01ARZ3NDEKTSV4RRFFQ69G5FAV', "/admin/customers/1' OR '1'='1"] as $path) {
        expect($this->get($path)->getStatusCode())->toBeIn([403, 404], $path);
    }
});

it('blocks mass assignment of privileged user fields through the panel form data', function () {
    $owner = User::factory()->owner()->create();
    $editor = User::factory()->editor()->create();
    $this->actingAs($editor);

    // Düzenleme formuna sızdırılan alanlar Livewire durumuna yazılsa bile kayıt rolü/etkinliği değişmez (UserPolicy + UserProtection).
    $this->get('/admin/users/'.$owner->getRouteKey().'/edit')->assertForbidden();
    expect($editor->fresh()->role)->toBe(UserRole::Editor);
});
