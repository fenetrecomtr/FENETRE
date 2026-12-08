<?php

use App\Support\DesignSystem\ButtonStyle;
use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\ComponentProp;
use App\Support\DesignSystem\ComponentStatus;
use App\Support\DesignSystem\ComponentVariants;
use App\Support\DesignSystem\UnknownComponentValue;
use Illuminate\Support\Facades\Exceptions;

/* Bileşen sözleşmesi: tek varyant yardımcısı (testte istisna, geliştirmede rapor, üretimde varsayılan) ve manifest biçimi. */

function badgeVariants(): ComponentVariants
{
    return new ComponentVariants('x-ui.badge', ['default', 'success', 'warning'], ['sm', 'md']);
}

it('accepts known values and gives the default for empty ones', function () {
    expect(badgeVariants()->variant('success'))->toBe('success')
        ->and(badgeVariants()->variant(null))->toBe('default')
        ->and(badgeVariants()->variant(''))->toBe('default')
        ->and(badgeVariants()->size(null))->toBe('md')
        ->and((new ComponentVariants('x-ui.demo', ['a'], ['lg', 'xl']))->size(null))->toBe('lg')
        ->and((new ComponentVariants('x-ui.demo', ['a'], ['sm', 'md'], 'sm'))->size(null))->toBe('sm');
});

it('turns a typo into an error in tests', function () {
    expect(fn () => badgeVariants()->variant('succes'))->toThrow(UnknownComponentValue::class, 'x-ui.badge: unknown variant "succes"')
        ->and(fn () => badgeVariants()->size('xl'))->toThrow(UnknownComponentValue::class);
});

it('reports and falls back in local development', function () {
    Exceptions::fake();
    $application = app();
    $runningUnitTests = $application['env'];
    $application['env'] = 'local';

    // `runningUnitTests()` ortam adından okunur: yerel geliştirme davranışı.
    expect(badgeVariants()->variant('succes'))->toBe('default');
    $application['env'] = $runningUnitTests;

    Exceptions::assertReported(UnknownComponentValue::class);
});

it('falls back silently in production', function () {
    Exceptions::fake();
    app()['env'] = 'production';

    expect(badgeVariants()->variant('succes'))->toBe('default');

    Exceptions::assertNothingReported();
});

it('refuses a default size outside the size list', function () {
    expect(fn () => new ComponentVariants('x-ui.demo', ['a'], ['sm'], 'md'))->toThrow(LogicException::class);
});

it('describes a component with props taken from its variant contract', function () {
    $contract = new ComponentContract(
        name: 'x-ui.button',
        status: ComponentStatus::Stable,
        since: '1.0',
        props: [ComponentProp::option('variant', ButtonStyle::variants()), ComponentProp::option('size', ButtonStyle::variants())],
        slots: ['default'],
        keyboard: ['Enter / Space' => 'activate'],
    );

    expect($contract->prop('variant')?->allowed)->toBe(ButtonStyle::VARIANTS)
        ->and($contract->prop('size')?->default)->toBe('md')
        ->and($contract->prop('missing'))->toBeNull();
});

it('rejects inconsistent contracts', function (Closure $build) {
    expect($build)->toThrow(LogicException::class);
})->with([
    'foreign name' => [fn () => new ComponentContract('ui.button', ComponentStatus::Stable, '1.0')],
    'deprecated without successor' => [fn () => new ComponentContract('x-ui.old', ComponentStatus::Deprecated, '1.0')],
    'successor while stable' => [fn () => new ComponentContract('x-ui.new', ComponentStatus::Stable, '1.0', successor: 'x-ui.other')],
    'repeated prop' => [fn () => new ComponentContract('x-ui.twice', ComponentStatus::Stable, '1.0', [new ComponentProp('a', 'string'), new ComponentProp('a', 'bool')])],
    'required with default' => [fn () => new ComponentProp('a', 'string', default: 'x', required: true)],
    'default outside the options' => [fn () => new ComponentProp('a', 'enum', ['x'], 'y')],
    'duplicate component' => [fn () => new ComponentManifest([
        new ComponentContract('x-ui.one', ComponentStatus::Stable, '1.0'),
        new ComponentContract('x-ui.one', ComponentStatus::Reserve, '1.0'),
    ])],
]);

it('discovers every family file and only documents components that exist', function () {
    $contracts = ComponentManifest::discover()->all();

    expect($contracts)->toBeArray();

    foreach ($contracts as $name => $contract) {
        $view = str_replace('.', '/', substr($name, 2));

        expect(is_file(resource_path("views/components/{$view}.blade.php")) || is_file(resource_path("views/components/{$view}/index.blade.php")))
            ->toBeTrue("Manifestte olup görünümü olmayan bileşen: {$name}");
    }
});
