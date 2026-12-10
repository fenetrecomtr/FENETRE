<?php

namespace App\Support\DesignSystem\Catalog;

use App\Support\DesignSystem\ComponentManifest;
use App\Support\DesignSystem\TokenCatalog;
use Illuminate\Support\Facades\Cache;

/**
 * Bir bileşen ailesinin CSS'te hangi token'ları okuduğu: `resources/css/ds/components/*.css` taranır, `.ui-<aile>` seçicili
 * kurallardaki `var(--…)` başvuruları toplanır. Liste elle yazılmaz; böylece katalog gerçek stil sayfasıyla ayrışmaz.
 *
 * Katman (tokens.css başlığındaki üç katman kuralı): ailenin kendi kuralında tanımlanan değişken "bileşen", `tokens.css`'te
 * `@theme`'de yazılı olan "semantik", ham renk rampası ve yarıçap tabanı "primitive"dir. Tarama sonucu dosya değişim zamanlarına
 * göre önbelleğe alınır.
 */
final class ComponentTokens
{
    /** Ham renk rampaları ve taban değerler (primitive katman, bkz. `tokens.css` başlığı). */
    private const PRIMITIVE = '/^(neutral|red|green|amber|cyan)-\d+$|^(shadow-color|radius)$/';

    public function __construct(private readonly ?string $directory = null, private readonly ?TokenCatalog $tokens = null, private readonly ?ComponentFamilies $families = null) {}

    /**
     * Ailenin okuduğu token'lar, katmana göre.
     *
     * @return array{component: list<string>, semantic: list<string>, primitive: list<string>}
     */
    public function for(string $family): array
    {
        $index = $this->index();
        $slug = ComponentFamilies::slug($family);
        $classes = $this->classesOf($slug);
        $siblings = $this->siblingClasses($slug);

        $defined = [];
        $read = [];

        foreach ($index as $class => $entry) {
            foreach ($classes as $candidate) {
                if ($this->matches($class, $candidate) && ! $this->belongsToSibling($class, $candidate, $siblings)) {
                    array_push($defined, ...$entry['defined']);
                    array_push($read, ...$entry['read']);
                }
            }
        }

        $defined = array_values(array_unique($defined));
        $result = ['component' => $defined, 'semantic' => [], 'primitive' => []];
        sort($result['component']);

        foreach (array_unique($read) as $name) {
            if (in_array($name, $defined, true)) {
                continue;
            }

            $result[preg_match(self::PRIMITIVE, $name) === 1 ? 'primitive' : 'semantic'][] = $name;
        }

        sort($result['semantic']);
        sort($result['primitive']);

        return $result;
    }

    /** @return list<string> Ailenin CSS sınıf adları (`section-` öneki sınıfta yoktur). */
    private function classesOf(string $slug): array
    {
        return array_values(array_unique([$slug, str_starts_with($slug, 'section-') ? substr($slug, 8) : $slug]));
    }

    /** @return list<string> Diğer ailelerin CSS sınıf adları. */
    private function siblingClasses(string $slug): array
    {
        $siblings = [];

        foreach (array_keys(($this->families ?? new ComponentFamilies(ComponentManifest::shared()))->all()) as $family) {
            if (ComponentFamilies::slug($family) !== $slug) {
                array_push($siblings, ...$this->classesOf(ComponentFamilies::slug($family)));
            }
        }

        return $siblings;
    }

    private function matches(string $class, string $candidate): bool
    {
        return $class === $candidate || str_starts_with($class, $candidate.'-');
    }

    /**
     * Sınıf, kardeş ailenin daha uzun adıyla eşleşiyorsa (`button` ailesi için `button-group`) o ailenindir.
     *
     * @param  list<string>  $siblings
     */
    private function belongsToSibling(string $class, string $candidate, array $siblings): bool
    {
        foreach ($siblings as $sibling) {
            if (strlen($sibling) > strlen($candidate) && $this->matches($class, $sibling)) {
                return true;
            }
        }

        return false;
    }

    /** Token'ın `tokens.css`'te yazıldığı hâli (takma ad çözülmeden); bileşen düzeyi değişkenlerde null. */
    public function definition(string $name): ?string
    {
        return ($this->tokens ?? new TokenCatalog)->raw($name);
    }

    /** @return array<string, array{defined: list<string>, read: list<string>}> Sınıf adı (`ui-` ön eksiz) => tanımlanan ve okunan değişkenler. */
    private function index(): array
    {
        $files = glob(($this->directory ?? resource_path('css/ds/components')).'/*.css') ?: [];
        $files = array_values(array_filter($files, fn (string $file): bool => ! in_array(basename($file), ['styleguide.css', 'print.css'], true)));
        $signature = md5(implode('|', array_map(fn (string $file): string => $file.filemtime($file), $files)));

        return Cache::remember('ds.component-tokens.'.$signature, 3600, fn (): array => $this->scan($files));
    }

    /**
     * @param  list<string>  $files
     * @return array<string, array{defined: list<string>, read: list<string>}>
     */
    private function scan(array $files): array
    {
        $index = [];

        foreach ($files as $file) {
            foreach ($this->rules((string) file_get_contents($file)) as [$selectors, $declaration]) {
                preg_match_all('/\.ui-([a-z0-9-]+)/', $selectors, $classes);
                preg_match_all('/var\(--([a-z0-9-]+)/', $declaration, $reads);
                $defines = preg_match('/^\s*--([a-z0-9-]+)\s*:/', $declaration, $definition) === 1 ? [$definition[1]] : [];

                foreach (array_unique($classes[1]) as $class) {
                    $index[$class]['defined'] = array_values(array_unique([...($index[$class]['defined'] ?? []), ...$defines]));
                    $index[$class]['read'] = array_values(array_unique([...($index[$class]['read'] ?? []), ...$reads[1]]));
                }
            }
        }

        return $index;
    }

    /**
     * CSS kaynağını düz (seçici zinciri, bildirim) çiftlerine ayırır. İç içe kurallarda seçici zinciri üst kuralları da taşır;
     * parantez ve tırnak içindeki `;`, `{`, `}` ayraç sayılmaz.
     *
     * @return list<array{0: string, 1: string}>
     */
    private function rules(string $css): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        $rules = [];
        $stack = [];
        $buffer = '';
        $depth = 0;
        $quote = null;

        for ($i = 0, $length = strlen($css); $i < $length; $i++) {
            $char = $css[$i];

            if ($quote !== null) {
                $buffer .= $char;
                $quote = $char === $quote ? null : $quote;

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '(') {
                $depth++;
            } elseif ($char === ')') {
                $depth--;
            } elseif ($depth === 0 && $char === '{') {
                $stack[] = trim($buffer);
                $buffer = '';

                continue;
            } elseif ($depth === 0 && ($char === ';' || $char === '}')) {
                if (trim($buffer) !== '' && $stack !== []) {
                    $rules[] = [implode(' ', $stack), $buffer];
                }

                $buffer = '';

                if ($char === '}') {
                    array_pop($stack);
                }

                continue;
            }

            $buffer .= $char;
        }

        return $rules;
    }
}
