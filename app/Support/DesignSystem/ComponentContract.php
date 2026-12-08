<?php

namespace App\Support\DesignSystem;

use Illuminate\Support\Facades\Lang;
use LogicException;

/** Tek bir tasarım sistemi bileşeninin makine okunur sözleşmesi (manifest kaydı). */
final class ComponentContract
{
    /**
     * Düz yazı (erişilebilirlik notu, klavye sonuçları, yuva açıklamaları) `lang/<dil>/ds_catalog.php` içindedir; sözleşme yalnız
     * yapıyı taşır.
     *
     * @param  string  $name  Blade adı (`x-ui.button`)
     * @param  string  $since  Bileşenin eklendiği tasarım sistemi sürümü (`1.0`, `2.0`)
     * @param  list<ComponentProp>  $props
     * @param  list<string>  $slots  Yuva adları (varsayılan yuva `default`)
     * @param  array<string, 'emits'|'listens'|'both'>  $events  Tarayıcı olayı => yönü
     * @param  array<string, string>  $keyboard  Tuşlar => `ds_catalog.keys.*` sonuç anahtarı; `{letter}` gibi parçalar çevrilir
     * @param  string|null  $successor  Yalnız `deprecated`: yerine geçen bileşen
     */
    public function __construct(
        public readonly string $name,
        public readonly ComponentStatus $status,
        public readonly string $since,
        public readonly array $props = [],
        public readonly array $slots = [],
        public readonly array $events = [],
        public readonly array $keyboard = [],
        public readonly ?string $successor = null,
    ) {
        if (! str_starts_with($name, 'x-ui.')) {
            throw new LogicException("Component contract \"{$name}\": the name must start with \"x-ui.\".");
        }

        if (($status === ComponentStatus::Deprecated) !== ($successor !== null)) {
            throw new LogicException("Component contract \"{$name}\": a successor is given exactly when the component is deprecated.");
        }

        if (version_compare($since, ComponentManifest::VERSION, '>')) {
            throw new LogicException("Component contract \"{$name}\": since \"{$since}\" is newer than the design system version ".ComponentManifest::VERSION.'.');
        }

        $propNames = array_map(fn (ComponentProp $prop): string => $prop->name, $props);

        if (count($propNames) !== count(array_unique($propNames))) {
            throw new LogicException("Component contract \"{$name}\": a prop is declared twice.");
        }
    }

    /** Adı verilen prop; yoksa null. */
    public function prop(string $name): ?ComponentProp
    {
        foreach ($this->props as $prop) {
            if ($prop->name === $name) {
                return $prop;
            }
        }

        return null;
    }

    /** Ön eksiz, dil anahtarına uygun ad (`x-ui.table.cell` => `table_cell`). */
    public function key(): string
    {
        return str_replace('.', '_', substr($this->name, strlen('x-ui.')));
    }

    /** Erişilebilirlik notu: rol, ad ve duyuru sorumluluğu. */
    public function accessibility(?string $locale = null): string
    {
        return (string) trans('ds_catalog.accessibility.'.$this->key(), [], $locale);
    }

    /**
     * Prop açıklaması. Sıra: bileşene özel (`overrides.<bileşen>.<prop>`), aynı adın türe özel anlamı (`props_typed.<prop>.<tür>`;
     * `size`, `tone`, `columns` gibi adlar türe göre farklı şey demektir), sonra ortak sözlük (`props.<prop>`).
     */
    public function describe(ComponentProp $prop): string
    {
        foreach (["overrides.{$this->key()}.{$prop->name}", "props_typed.{$prop->name}.{$prop->type}"] as $key) {
            if (Lang::has("ds_catalog.{$key}")) {
                return (string) trans("ds_catalog.{$key}");
            }
        }

        return (string) trans("ds_catalog.props.{$prop->name}");
    }

    /**
     * İzinli bir değerin "ne zaman kullanılır" cümlesi: bileşene özel (`values.<bileşen>.<prop>.<değer>`) ya da ortak
     * (`values.<prop>.<değer>`, ör. `variant.outline`); yazılmamışsa null.
     */
    public function valueHelp(ComponentProp $prop, string $value): ?string
    {
        foreach (["values.{$this->key()}.{$prop->name}.{$value}", "values.{$prop->name}.{$value}"] as $key) {
            if (Lang::has("ds_catalog.{$key}")) {
                return (string) trans("ds_catalog.{$key}");
            }
        }

        return null;
    }
}
