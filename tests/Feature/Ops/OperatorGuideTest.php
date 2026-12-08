<?php

use App\Models\User;
use App\Support\Ops\Guide\OperatorGuide;
use App\Support\Pwa\PwaSurface;

/** @return list<string> Rehberde adı geçen tüm ortam anahtarları. */
function guideEnvKeys(): array
{
    $groups = (new ReflectionClassConstant(OperatorGuide::class, 'ENV_GROUPS'))->getValue();

    return array_merge(...array_values($groups));
}

it('has real texts for every section in every supported language', function () {
    foreach (array_keys(config('locales.supported')) as $locale) {
        app()->setLocale($locale);

        foreach (app(OperatorGuide::class)->sections() as $section) {
            expect($section['title'])->not->toStartWith('ops_guide.')->not->toBe('')
                ->and($section['intro'])->not->toStartWith('ops_guide.')->not->toBe('');

            foreach ($section['blocks'] as $block) {
                $texts = [$block['heading'], $block['note'], ...$block['steps'], ...array_column($block['rows'], 1)];

                foreach ($texts as $text) {
                    expect($text)->not->toStartWith('ops_guide.');
                }
            }
        }
    }
});

it('lists only environment keys the application actually reads', function () {
    $known = file_get_contents(base_path('.env.example'));

    foreach (glob(base_path('config/*.php')) as $file) {
        $known .= file_get_contents($file);
    }

    $known .= file_get_contents(base_path('vendor/spatie/laravel-pdf/config/laravel-pdf.php'));

    foreach (guideEnvKeys() as $key) {
        expect($known)->toContain($key);
    }
});

it('never prints an environment value, only key names', function () {
    config(['app.key' => 'base64:SECRETVALUEDONOTLEAK1234567890abcdef=', 'billing.gateways.stripe.secret_key' => 'sk_live_SECRETVALUE']);

    $markdown = app(OperatorGuide::class)->markdown();

    expect($markdown)->not->toContain('SECRETVALUEDONOTLEAK')->not->toContain('sk_live_SECRETVALUE')
        ->and($markdown)->toContain('STRIPE_SECRET_KEY')->toContain('APP_KEY');
});

it('builds provider URLs from the route table, so no domain or path is hardcoded', function () {
    $markdown = app(OperatorGuide::class)->markdown();

    expect($markdown)->toContain(route('hooks.billing.payments', ['driver' => 'iyzico']))
        ->toContain(route('hooks.billing.payments', ['driver' => 'stripe']))
        ->toContain(route('ops.csp-report'))
        ->toContain('billing:check-config')->toContain('ops:env:check');
});

it('writes the guide to a file in the requested language', function () {
    $path = tempnam(sys_get_temp_dir(), 'guide');

    $this->artisan('ops:guide', ['--locale' => 'de', '--output' => $path])->assertSuccessful();

    expect(file_get_contents($path))->toContain('# '.__('ops_guide.title', [], 'de'));

    unlink($path);
});

it('fails clearly when the output file cannot be written', function () {
    $this->artisan('ops:guide', ['--output' => '/nonexistent-dir/guide.md'])->assertFailed();
});

it('shows the guide page to administrators with the health permission only', function () {
    $this->actingAs(User::factory()->owner()->create());
    $this->get(PwaSurface::panelPath().'/system/setup-guide')->assertOk()->assertSee(__('ops_guide.title'));

    auth()->logout();
    $this->actingAs(User::factory()->viewer()->create());
    $this->get(PwaSurface::panelPath().'/system/setup-guide')->assertForbidden();
});
