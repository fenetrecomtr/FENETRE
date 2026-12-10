<?php

use App\Support\DesignSystem\TokenCatalog;
use App\Support\DesignSystem\Tokens\DtcgExporter;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

/*
| DTCG dışa aktarımı CSS ile eşittir: her token belgede tam bir kez bulunur, her takma ad aynı türde bir token'a çözülür ve
| renkler tarayıcının gördüğü değerlerdir.
*/

/** @return array<string, array<string, mixed>> `grup.anahtar` => token */
function exportedTokens(array $document): array
{
    $tokens = [];

    foreach ($document as $group => $members) {
        if (str_starts_with($group, '$')) {
            continue;
        }

        foreach ($members as $key => $token) {
            $tokens["{$group}.{$key}"] = $token;
        }
    }

    return $tokens;
}

/** @return list<string> CSS dosyasında bildirilen token adları (yorumlar ve Tailwind temizleme satırları dışında). */
function declaredTokenNames(): array
{
    $css = (string) preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(resource_path('css/ds/tokens.css')));
    preg_match_all('/^\s*(--[a-z0-9-]+):(?!\s*initial\s*;)[^;]+;/m', $css, $matches);

    return $matches[1];
}

it('carries every CSS token exactly once', function (): void {
    $document = (new DtcgExporter)->export();
    $names = array_merge(
        array_values(array_filter(array_map(fn (array $token): ?string => $token['$extensions'][DtcgExporter::EXTENSION]['name'] ?? null, exportedTokens($document)))),
        array_keys($document['$extensions'][DtcgExporter::EXTENSION]['cssOnly']),
    );

    expect(declaredTokenNames())->toHaveCount(count(array_unique(declaredTokenNames())))
        ->and($names)->toEqualCanonicalizing(declaredTokenNames());
});

it('keeps outside the format only what the format cannot express', function (): void {
    $cssOnly = array_keys((new DtcgExporter)->export()['$extensions'][DtcgExporter::EXTENSION]['cssOnly']);

    expect($cssOnly)->toEqualCanonicalizing(['--animate-spin', '--animate-pulse', '--animate-fade-in', '--underline-color', '--viewport-inline-max', '--beam-angle', '--beam-repeat', '--beam-stripes']);
});

it('gives every token a standard type and every alias a target of the same type', function (): void {
    $tokens = exportedTokens((new DtcgExporter)->export());

    foreach ($tokens as $path => $token) {
        expect($token['$type'])->toBeIn(['color', 'dimension', 'duration', 'number', 'cubicBezier', 'fontFamily', 'fontWeight', 'shadow', 'typography'], $path);

        $value = $token['$value'];
        $seen = [$path];

        while (is_string($value) && str_starts_with($value, '{')) {
            $target = trim($value, '{}');

            expect($tokens)->toHaveKey($target)
                ->and($tokens[$target]['$type'])->toBe($token['$type'], "{$path} -> {$target}")
                ->and($seen)->not->toContain($target);

            $seen[] = $target;
            $value = $tokens[$target]['$value'];
        }
    }
});

it('writes aliases for plain references and resolved values for expressions', function (): void {
    $tokens = exportedTokens((new DtcgExporter)->export());
    $catalog = app(TokenCatalog::class);

    expect($tokens['color.primary']['$value'])->toBe('{neutral.1000}')
        ->and($tokens['radius.lg']['$value'])->toBe('{radius.base}')
        ->and($tokens['neutral.1000']['$value']['hex'])->toBe($catalog->color('neutral-1000'))
        ->and($tokens['color.secondary-hover']['$value']['hex'])->toBe($catalog->color('color-secondary-hover'))
        ->and($tokens['color.secondary-hover']['$extensions'][DtcgExporter::EXTENSION]['value'])->toContain('color-mix(')
        ->and($tokens['color.scrim']['$value']['alpha'])->toBe(0.4)
        ->and($tokens['radius.sm']['$value'])->toBe(['value' => 0.25, 'unit' => 'rem'])
        ->and($tokens['duration.fast']['$value'])->toBe(['value' => 120, 'unit' => 'ms'])
        ->and($tokens['shadow.sm']['$value'])->toHaveCount(2)
        ->and($tokens['neutral.900']['$description'])->toStartWith('oklch(');
});

it('marks a token deprecated from its comment', function (): void {
    $file = storage_path('framework/testing/deprecated-tokens.css');
    File::ensureDirectoryExists(dirname($file));
    File::put($file, "@theme static {\n    --gap-old: 1rem; /* Eski boşluk @deprecated --gap-new kullanın */\n    --gap-new: var(--gap-old);\n}\n");

    $tokens = exportedTokens((new DtcgExporter($file))->export());

    expect($tokens['gap.old']['$deprecated'])->toBe('--gap-new kullanın')
        ->and($tokens['gap.old']['$description'])->toBe('Eski boşluk')
        ->and($tokens['gap.new']['$value'])->toBe('{gap.old}');

    File::delete($file);
});

it('writes the document through the command and insists on the token file suffix', function (): void {
    $file = storage_path('framework/testing/export/design.tokens.json');

    expect(Artisan::call('design:tokens', ['--output' => $file]))->toBe(0)
        ->and(json_decode((string) file_get_contents($file), true))->toHaveKeys(['$schema', 'color', 'neutral', '$extensions']);

    expect(Artisan::call('design:tokens', ['--output' => storage_path('framework/testing/export/design.json')]))->toBe(1)
        ->and(Artisan::call('design:tokens'))->toBe(0)
        ->and(json_decode(Artisan::output(), true))->toHaveKey('color');

    File::deleteDirectory(dirname($file));
});

it('describes a token only with its own comment, never with a section heading', function (): void {
    $document = (new DtcgExporter)->export();
    $tokens = exportedTokens($document);
    $descriptions = array_filter(array_map(fn (array $token): ?string => $token['$description'] ?? null, $tokens));

    // Bir bölüm başlığı onlarca token'a kopyalanmaz.
    expect(array_count_values($descriptions))->each->toBeLessThanOrEqual(16)
        ->and($tokens['color.input-hover']['$description'])->toStartWith('Form alanı')
        ->and(collect($document['$extensions'][DtcgExporter::EXTENSION]['sections'])->pluck('title')->implode(' '))->toContain('Renk');
});

it('exports the high contrast preference as a mode', function (): void {
    $mode = (new DtcgExporter)->export()['$extensions'][DtcgExporter::EXTENSION]['modes']['contrast-more'];

    expect($mode['color.border'])->toBe('{neutral.500}')
        ->and($mode)->toHaveKey('ring.width');
});

it('derives the type scale as composite tokens and the spacing scale from the base unit', function (): void {
    $tokens = exportedTokens((new DtcgExporter)->export());

    expect($tokens['typography.lg']['$type'])->toBe('typography')
        ->and($tokens['typography.lg']['$value']['fontSize'])->toBe('{text.lg}')
        ->and($tokens['typography.lg']['$value']['lineHeight'])->toBe(1.375)
        ->and($tokens['spacing.scale-4']['$value'])->toBe(['value' => 1, 'unit' => 'rem'])
        ->and($tokens['spacing.scale-0-5']['$value'])->toBe(['value' => 0.125, 'unit' => 'rem']);
});
