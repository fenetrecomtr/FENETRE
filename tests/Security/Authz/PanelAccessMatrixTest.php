<?php

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Support\Security\ExpectedPanelMatrix;
use Tests\Support\Security\PanelMatrix;
use Tests\Support\Security\PanelSurface;
use Tests\Support\Security\Roles;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

/*
| Yönetim paneli yetki matrisi: her Resource/sayfa x 5 rol x yetenek. Beklenen harita elle yazılmıştır
| (`ExpectedPanelMatrix`); gerçek durum Filament'in yeteneklerinden hesaplanır ve karşılaştırılır. Yeni bir Resource ya da sayfa
| eklenip matrise satır eklenmezse "eksik satır" testi kırmızı olur.
*/

it('has an expected-matrix row for every panel resource and page and no stale rows', function () {
    $panel = Filament::getPanel('admin');

    expect(array_keys(ExpectedPanelMatrix::resources()))->toEqualCanonicalizing(array_values($panel->getResources()))
        ->and(array_keys(ExpectedPanelMatrix::pages()))->toEqualCanonicalizing(array_values($panel->getPages()));
});

it('matches the expected authorization matrix for every resource and page', function (UserRole $role) {
    $this->actingAs($user = Roles::user($role));
    PanelMatrix::actingAs($user);

    $actualResources = PanelMatrix::resources();
    $actualPages = PanelMatrix::pages();

    foreach (ExpectedPanelMatrix::resources() as $resource => $byRole) {
        expect($actualResources[$resource] ?? null)->toBe($byRole[$role->value], "{$role->value} on {$resource}");
    }

    foreach (ExpectedPanelMatrix::pages() as $page => $byRole) {
        expect($actualPages[$page] ?? null)->toBe($byRole[$role->value], "{$role->value} on {$page}");
    }
})->with(Roles::dataset());

it('never lets a non-owner force delete and never lets a viewer write', function () {
    foreach (ExpectedPanelMatrix::resources() as $resource => $byRole) {
        foreach ($byRole as $role => $cell) {
            [$viewAny, $create, $edit, $delete, , $forceDelete, $restore] = str_split($cell);

            if ($role !== 'owner') {
                expect($forceDelete)->not->toBe('1', "{$role} may force delete {$resource}");
            }

            if ($role === 'viewer') {
                expect([$create, $edit, $delete, $restore])->each->not->toBe('1', "viewer writes {$resource}");
            }

            // Kayıt işlemi yetkisi olan rol, listeyi de görebilmelidir (görünmez ama yazabilen rol olmaz).
            if ($viewAny === '0') {
                expect([$create, $edit, $delete])->each->not->toBe('1', "{$role} writes without list access on {$resource}");
            }
        }
    }
});

it('registers an authorization policy for every panel resource model', function () {
    foreach (Filament::getPanel('admin')->getResources() as $resource) {
        expect(Gate::getPolicyFor($resource::getModel()))->not->toBeNull("{$resource} has no policy");
    }
});

it('redirects every panel page to the login screen for anonymous visitors', function () {
    foreach (PanelSurface::staticPages() as $name => $path) {
        $response = $this->get($path);

        expect($response->getStatusCode())->toBe(302, "{$path} ({$name}) answered {$response->getStatusCode()}")
            ->and((string) $response->headers->get('Location'))->toContain('/login');
    }
});

it('answers 403 at the route for every denied index and create page', function (UserRole $role) {
    $this->actingAs($user = Roles::user($role));
    PanelMatrix::actingAs($user);
    // Reddedilen her adres toplanır; sahip gibi hiç reddi olmayan rol de boş sızıntı listesiyle doğrulanır.
    $opened = [];
    $probe = function (string $url, string $what) use (&$opened, $role): void {
        if ($this->get($url)->getStatusCode() !== 403) {
            $opened[] = "{$role->value} opened {$what}";
        }
    };

    foreach (ExpectedPanelMatrix::resources() as $resource => $byRole) {
        [$viewAny, $create] = str_split($byRole[$role->value]);
        $pages = $resource::getPages();

        if ($viewAny === '0' && isset($pages['index'])) {
            $probe($resource::getUrl('index'), "the list of {$resource}");
        }

        if ($create === '0' && isset($pages['create'])) {
            $probe($resource::getUrl('create'), "the create form of {$resource}");
        }
    }

    foreach (ExpectedPanelMatrix::pages() as $page => $byRole) {
        if ($byRole[$role->value] === '0') {
            $probe($page::getUrl(), $page);
        }
    }

    expect($opened)->toBe([]);
})->with(Roles::dataset());

it('keeps a deactivated user out of the panel even with a live session', function () {
    User::factory()->owner()->create();
    $user = User::factory()->admin()->create();
    $this->actingAs($user);
    $this->get('/admin')->assertOk();

    User::query()->whereKey($user->getKey())->update(['is_active' => false]);

    // Her istekte kullanıcı yeniden yüklenir; bellekteki eski nesne yerine güncel kayıtla yeni bir istek simüle edilir.
    $this->actingAs($user->fresh());

    expect($this->get('/admin')->getStatusCode())->toBeIn([302, 401, 403]);
});
