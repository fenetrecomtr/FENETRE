<?php

namespace App\Support\DesignSystem\Catalog;

use App\Support\DesignSystem\ComponentContract;
use App\Support\DesignSystem\ComponentProp;
use Illuminate\Support\Facades\Blade;

/**
 * Bileşen sayfasının varyant/boyut ve durum matrisleri. Her bileşenin tek bir Blade kalıbı vardır; `{attrs}` yerine o hücrenin
 * `variant`/`size` öznitelikleri, `{id}` yerine sayfada benzersiz bir kimlik yazılır. İzinli değerler manifestten okunur, burada
 * ikinci kez yazılmaz; manifeste yeni bir seçenek eklendiğinde matris ve testi kendiliğinden genişler.
 */
final class ComponentExamples
{
    private const TEMPLATES = [
        'x-ui.accordion' => '<x-ui.accordion {attrs} group="{id}"><x-ui.accordion.item :title="$s[\'title\']" open>{{ $s[\'text\'] }}</x-ui.accordion.item><x-ui.accordion.item :title="$s[\'other\']">{{ $s[\'text\'] }}</x-ui.accordion.item></x-ui.accordion>',
        'x-ui.alert' => '<x-ui.alert {attrs} :title="$s[\'title\']">{{ $s[\'text\'] }}</x-ui.alert>',
        'x-ui.alert-dialog' => '<x-ui.overlay-trigger for="{id}" variant="outline" size="sm">{{ $s[\'title\'] }}</x-ui.overlay-trigger><x-ui.alert-dialog id="{id}" {attrs} :title="$s[\'title\']" :description="$s[\'text\']" :confirm="$s[\'action\']" />',
        'x-ui.avatar' => '<x-ui.avatar {attrs} :name="$s[\'name\']" />',
        'x-ui.avatar-group' => '<x-ui.avatar-group {attrs} :more="3"><x-ui.avatar {attrs} :name="$s[\'name\']" /><x-ui.avatar {attrs} :name="$s[\'other\']" /></x-ui.avatar-group>',
        'x-ui.badge' => '<x-ui.badge {attrs}>{{ $s[\'item\'] }}</x-ui.badge>',
        'x-ui.button' => '<x-ui.button {attrs} {icon}>{text}</x-ui.button>',
        'x-ui.byline' => '<x-ui.byline {attrs} :name="$s[\'name\']" />',
        'x-ui.callout' => '<x-ui.callout {attrs} :title="$s[\'title\']">{{ $s[\'text\'] }}</x-ui.callout>',
        'x-ui.card' => '<x-ui.card {attrs}><x-ui.card.header><x-ui.card.title>{{ $s[\'title\'] }}</x-ui.card.title><x-ui.card.description>{{ $s[\'text\'] }}</x-ui.card.description></x-ui.card.header></x-ui.card>',
        'x-ui.chip' => '<x-ui.chip {attrs}>{{ $s[\'item\'] }}</x-ui.chip>',
        'x-ui.combobox' => '<x-ui.combobox id="{id}" name="{id}" {attrs} :aria-label="$s[\'title\']" :options="[\'1\' => $s[\'item\'], \'2\' => $s[\'other\']]" />',
        'x-ui.contact-list' => '<x-ui.contact-list {attrs}><x-ui.contact-list.item icon="phone" :label="$s[\'title\']">{{ $s[\'value\'] }}</x-ui.contact-list.item></x-ui.contact-list>',
        'x-ui.description-list' => '<x-ui.description-list {attrs}><x-ui.description-list.item :term="$s[\'title\']">{{ $s[\'value\'] }}</x-ui.description-list.item></x-ui.description-list>',
        'x-ui.dialog' => '<x-ui.overlay-trigger for="{id}" variant="outline" size="sm">{{ $s[\'title\'] }}</x-ui.overlay-trigger><x-ui.dialog id="{id}" {attrs} :title="$s[\'title\']"><p>{{ $s[\'text\'] }}</p></x-ui.dialog>',
        'x-ui.dropdown-item' => '<div role="menu" aria-label="{id}"><x-ui.dropdown-item {attrs}>{{ $s[\'action\'] }}</x-ui.dropdown-item></div>',
        'x-ui.empty-state' => '<x-ui.empty-state {attrs} icon="inbox" :title="$s[\'title\']" :description="$s[\'text\']" />',
        'x-ui.faq' => '<x-ui.faq {attrs} group="{id}" :items="[[\'question\' => $s[\'title\'], \'answer\' => $s[\'text\']]]" />',
        'x-ui.footer' => '<x-ui.footer {attrs} :label="\'{id}\'" :copyright="$s[\'text\']" :columns="[[\'label\' => $s[\'title\'], \'items\' => [[\'label\' => $s[\'item\'], \'href\' => \'#{id}\']]]]" />',
        'x-ui.heading' => '<x-ui.heading level="3" {attrs}>{{ $s[\'title\'] }}</x-ui.heading>',
        'x-ui.icon' => '<x-ui.icon name="star" {attrs} />',
        'x-ui.icon-line' => '<x-ui.icon-line icon="check" {attrs}>{{ $s[\'text\'] }}</x-ui.icon-line>',
        'x-ui.input' => '<x-ui.input id="{id}" {attrs} :aria-label="$s[\'title\']" :value="$s[\'value\']" />',
        'x-ui.input-group' => '<x-ui.input-group {attrs}><x-slot:prefix><x-ui.icon name="magnifying-glass" size="sm" /></x-slot:prefix><x-ui.input id="{id}" :aria-label="$s[\'title\']" /></x-ui.input-group>',
        'x-ui.language-switcher' => '<x-ui.language-switcher {attrs} align="start" :label="\'{id}\'" :items="[[\'locale\' => \'tr\', \'label\' => \'Türkçe\', \'href\' => \'#{id}\', \'current\' => true], [\'locale\' => \'en\', \'label\' => \'English\', \'href\' => \'#{id}\']]" />',
        'x-ui.link' => '<x-ui.link href="#{id}" {attrs}>{{ $s[\'item\'] }}</x-ui.link>',
        'x-ui.list' => '<x-ui.list {attrs}><x-ui.list.item :title="$s[\'item\']" :description="$s[\'text\']" /><x-ui.list.item :title="$s[\'other\']" /></x-ui.list>',
        'x-ui.number-stepper' => '<x-ui.number-stepper id="{id}" {attrs} :aria-label="$s[\'title\']" value="1" min="0" max="9" />',
        'x-ui.overlay-trigger' => '<x-ui.overlay-trigger for="{id}" {attrs} {icon}>{{ $s[\'action\'] }}</x-ui.overlay-trigger><x-ui.dialog id="{id}" :title="$s[\'title\']"><p>{{ $s[\'text\'] }}</p></x-ui.dialog>',
        'x-ui.page-header' => '<x-ui.page-header as="h2" {attrs} :title="$s[\'title\']" :description="$s[\'text\']" />',
        'x-ui.pagination' => '<x-ui.pagination {attrs} :current="2" :last="5" href="#{id}-:page" :label="\'{id}\'" />',
        'x-ui.post-meta' => '<x-ui.post-meta {attrs} :published="\Illuminate\Support\Carbon::create(2026, 1, 15)" :minutes="4" />',
        'x-ui.price' => '<x-ui.price {attrs} amount="€ 149" period="/" />',
        'x-ui.progress' => '<x-ui.progress {attrs} :value="60" :label="$s[\'title\']" />',
        'x-ui.prose' => '<x-ui.prose {attrs}><p>{{ $s[\'text\'] }}</p></x-ui.prose>',
        'x-ui.quote' => '<x-ui.quote {attrs} :author="$s[\'name\']">{{ $s[\'text\'] }}</x-ui.quote>',
        'x-ui.section-head' => '<x-ui.section-head :level="3" {attrs} :title="$s[\'title\']" />',
        'x-ui.section.cta-band' => '<x-ui.section.cta-band {attrs} id="{id}" :title="\'{id}\'" :description="$s[\'text\']" :actions="[[\'label\' => $s[\'action\'], \'href\' => \'#{id}\']]" />',
        'x-ui.segmented' => '<x-ui.segmented name="{id}" {attrs} :label="$s[\'title\']" :options="[\'1\' => $s[\'item\'], \'2\' => $s[\'other\']]" />',
        'x-ui.select' => '<x-ui.select id="{id}" {attrs} :aria-label="$s[\'title\']"><option>{{ $s[\'item\'] }}</option><option>{{ $s[\'other\'] }}</option></x-ui.select>',
        'x-ui.select-menu' => '<x-ui.select-menu id="{id}" name="{id}" {attrs} :aria-label="$s[\'title\']" :options="[\'1\' => $s[\'item\'], \'2\' => $s[\'other\']]" value="1" />',
        'x-ui.skeleton' => '<x-ui.skeleton {attrs} />',
        'x-ui.spinner' => '<x-ui.spinner {attrs} :label="$s[\'title\']" />',
        'x-ui.stat' => '<x-ui.stat {attrs} :label="$s[\'title\']" value="42" />',
        'x-ui.table' => '<x-ui.table {attrs} label="{id}"><x-ui.table.header><x-ui.table.row><x-ui.table.head>{{ $s[\'title\'] }}</x-ui.table.head></x-ui.table.row></x-ui.table.header><x-ui.table.body><x-ui.table.row><x-ui.table.cell>{{ $s[\'value\'] }}</x-ui.table.cell></x-ui.table.row></x-ui.table.body></x-ui.table>',
        'x-ui.table-of-contents' => '<x-ui.table-of-contents {attrs} :title="\'{id}\'" :items="[[\'id\' => \'{id}\', \'label\' => $s[\'item\'], \'level\' => 2]]" />',
        'x-ui.tabs' => '<x-ui.tabs name="{id}" {attrs}><x-ui.tabs.list :label="$s[\'title\']"><x-ui.tabs.trigger tab="a">{{ $s[\'item\'] }}</x-ui.tabs.trigger><x-ui.tabs.trigger tab="b">{{ $s[\'other\'] }}</x-ui.tabs.trigger></x-ui.tabs.list><x-ui.tabs.panel tab="a">{{ $s[\'text\'] }}</x-ui.tabs.panel><x-ui.tabs.panel tab="b">{{ $s[\'value\'] }}</x-ui.tabs.panel></x-ui.tabs>',
        'x-ui.tag-list' => '<x-ui.tag-list {attrs} :label="\'{id}\'"><x-ui.tag-list.item>{{ $s[\'item\'] }}</x-ui.tag-list.item><x-ui.tag-list.item>{{ $s[\'other\'] }}</x-ui.tag-list.item></x-ui.tag-list>',
        'x-ui.tag-list.item' => '<x-ui.tag-list :label="\'{id}\'"><x-ui.tag-list.item {attrs}>{{ $s[\'item\'] }}</x-ui.tag-list.item></x-ui.tag-list>',
        'x-ui.text' => '<x-ui.text {attrs}>{{ $s[\'text\'] }}</x-ui.text>',
        'x-ui.timeline' => '<x-ui.timeline {attrs}><x-ui.timeline.item :title="$s[\'item\']" status="complete" icon="check" /><x-ui.timeline.item :title="$s[\'other\']" status="current" icon="check" /></x-ui.timeline>',
        'x-ui.toast' => '<x-ui.toast {attrs} :title="$s[\'title\']" :description="$s[\'text\']" />',
    ];

    /** Durum matrisi: bileşen => gösterilecek durumlar. `hover`, `focus` ve `pressed` betikle gerçek stil kurallarından üretilir. */
    private const STATES = [
        'x-ui.button' => ['default', 'hover', 'focus', 'pressed', 'disabled', 'loading'],
        'x-ui.checkbox' => ['default', 'hover', 'focus', 'checked', 'indeterminate', 'disabled', 'invalid'],
        'x-ui.chip' => ['default', 'hover', 'focus', 'pressed'],
        'x-ui.combobox' => ['default', 'hover', 'focus', 'disabled', 'invalid'],
        'x-ui.input' => ['default', 'hover', 'focus', 'disabled', 'readonly', 'invalid'],
        'x-ui.link' => ['default', 'hover', 'focus', 'pressed', 'current'],
        'x-ui.radio' => ['default', 'hover', 'focus', 'checked', 'disabled', 'invalid'],
        'x-ui.select' => ['default', 'hover', 'focus', 'disabled', 'invalid'],
        'x-ui.select-menu' => ['default', 'hover', 'focus', 'disabled', 'invalid'],
        'x-ui.switch' => ['default', 'hover', 'focus', 'checked', 'disabled', 'invalid'],
        'x-ui.textarea' => ['default', 'hover', 'focus', 'disabled', 'readonly', 'invalid'],
    ];

    /** Durum hücresinin kalıbı (matris kalıbından farklıysa). */
    private const STATE_TEMPLATES = [
        'x-ui.checkbox' => '<x-ui.checkbox id="{id}" :label="$s[\'item\']" {state} />',
        'x-ui.radio' => '<x-ui.radio id="{id}" name="{id}" :label="$s[\'item\']" {state} />',
        'x-ui.switch' => '<x-ui.switch id="{id}" :label="$s[\'item\']" {state} />',
        'x-ui.textarea' => '<x-ui.textarea id="{id}" rows="2" :aria-label="$s[\'title\']" {state}>{{ $s[\'value\'] }}</x-ui.textarea>',
        'x-ui.chip' => '<x-ui.chip :pressed="false" {state}>{{ $s[\'item\'] }}</x-ui.chip>',
        'x-ui.button' => '<x-ui.button {state}>{{ $s[\'action\'] }}</x-ui.button>',
        'x-ui.input' => '<x-ui.input id="{id}" :aria-label="$s[\'title\']" :value="$s[\'value\']" {state} />',
        'x-ui.select' => '<x-ui.select id="{id}" :aria-label="$s[\'title\']" {state}><option>{{ $s[\'item\'] }}</option></x-ui.select>',
        'x-ui.select-menu' => '<x-ui.select-menu id="{id}" name="{id}" :aria-label="$s[\'title\']" :options="[\'1\' => $s[\'item\']]" {state} />',
        'x-ui.combobox' => '<x-ui.combobox id="{id}" name="{id}" :aria-label="$s[\'title\']" :options="[\'1\' => $s[\'item\']]" {state} />',
        'x-ui.link' => '<x-ui.link href="#{id}" {state}>{{ $s[\'item\'] }}</x-ui.link>',
    ];

    /** Gerçek öznitelikle gösterilen durumlar. */
    private const STATE_ATTRIBUTES = [
        'disabled' => 'disabled', 'readonly' => 'readonly', 'invalid' => 'invalid aria-invalid="true"',
        'loading' => 'loading', 'checked' => 'checked', 'indeterminate' => 'indeterminate', 'current' => 'current',
    ];

    /**
     * Bileşenin matris eksenleri: boş olmayan `variant` ve `size` seçenekleri.
     *
     * @return array<string, list<string|null>> eksen adı => seçenekler (`null`: varsayılanı olmayan seçimlik prop'un verilmemiş hâli)
     */
    public function axes(ComponentContract $contract): array
    {
        $axes = [];

        foreach (['variant', 'size'] as $name) {
            $prop = $contract->prop($name);

            if ($prop instanceof ComponentProp && $prop->type === 'enum' && $prop->allowed !== []) {
                $axes[$name] = $prop->default === null ? [null, ...$prop->allowed] : $prop->allowed;
            }
        }

        return $axes;
    }

    public function hasTemplate(string $component): bool
    {
        return isset(self::TEMPLATES[$component]);
    }

    /**
     * Her varyant × boyut hücresi: etiketli, canlı bileşen.
     *
     * @return list<array{variant: ?string, size: ?string, label: string, html: string}>
     */
    public function matrix(ComponentContract $contract): array
    {
        $axes = $this->axes($contract);

        if ($axes === [] || ! $this->hasTemplate($contract->name)) {
            return [];
        }

        $cells = [];

        foreach ($axes['variant'] ?? [false] as $variant) {
            foreach ($axes['size'] ?? [false] as $size) {
                $attributes = [];
                $label = [];

                foreach (['variant' => $variant, 'size' => $size] as $name => $value) {
                    if ($value === false) {
                        continue;
                    }

                    if ($value !== null) {
                        $attributes[] = $name.'="'.$value.'"';
                    }

                    $label[] = $name.': '.($value ?? '—');
                }

                $cells[] = [
                    'variant' => $variant === false ? null : $variant,
                    'size' => $size === false ? null : $size,
                    'label' => implode(' · ', $label),
                    'html' => $this->render(self::TEMPLATES[$contract->name], $contract->key().'-'.count($cells), [
                        '{attrs}' => implode(' ', $attributes),
                        // Yalnız ikonlu boyutlar erişilebilir ad ve ikon ister.
                        '{icon}' => is_string($size) && str_starts_with($size, 'icon') ? 'icon="plus" :aria-label="$s[\'action\']"' : '',
                        // Kare düğmede görünür metin yoktur (ad `aria-label`dan gelir); metin kareyi taşırır.
                        '{text}' => is_string($size) && str_starts_with($size, 'icon') ? '' : '{{ $s[\'action\'] }}',
                    ]),
                ];
            }
        }

        return $cells;
    }

    /** @return list<array{state: string, html: string}> */
    public function states(ComponentContract $contract): array
    {
        $cells = [];

        foreach (self::STATES[$contract->name] ?? [] as $state) {
            $cells[] = [
                'state' => $state,
                'html' => $this->render(self::STATE_TEMPLATES[$contract->name], $contract->key().'-state-'.$state, ['{state}' => self::STATE_ATTRIBUTES[$state] ?? '']),
            ];
        }

        return $cells;
    }

    /** @param  array<string, string>  $replacements */
    private function render(string $template, string $id, array $replacements): string
    {
        $source = strtr($template, ['{id}' => 'sg-x-'.str_replace(['.', '_'], '-', $id)] + $replacements);

        return Blade::render($source, ['s' => trans('ds_catalog.sample')]);
    }
}
