<?php

namespace App\Site\Blocks;

use App\Enums\Cms\BlockSet;
use App\Site\Rendering\SiteContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sayfa oluşturucu bloğunun taban sınıfı. Bir blok TEK sınıftır: veri şeması (`fields()`), doğrulama,
 * arama/Markdown metin çıkarımı ve yapısal veri katkısı buradan türer. Bloğun görünümü (şablon) bu sınıfın
 * konusu değildir; blok anahtarına göre `app/Site/Rendering/Sections` altındaki eşleyici çizer.
 *
 * Yeni blok eklemek: `app/Site/Blocks/{Ad}Block.php` sınıfı + `app/Site/Rendering/Sections/**` altında aynı anahtarlı
 * eşleyici (`SectionMapper`) + `resources/views/site/**` görünümü + `lang/*` dosyalarında blok etiketi (`cms.blocks`) ve
 * alan etiketleri (`cms_panel.block_fields`). Eşleyicisi olmayan blok sayfada sessizce atlanır (`BlockRenderer`).
 * Kayıt defteri sınıfı dizinden otomatik bulur.
 *
 * Blok anahtarı sınıf adından türer: `CtaBannerBlock` -> `cta_banner`.
 */
abstract class Block
{
    /** Heroicons adı (`heroicon-o-...`): blok seçicide gösterilir. */
    abstract public function icon(): string;

    /** @return list<BlockField> Bloğa özgü alanlar. */
    abstract protected function fields(): array;

    public function key(): string
    {
        return Str::snake(Str::beforeLast(class_basename($this), 'Block'));
    }

    /** Arayüz dilinde blok adı. */
    public function label(): string
    {
        return __('cms.blocks.'.$this->key());
    }

    /**
     * Bloğun kullanılabildiği kümeler; varsayılan: her küme.
     *
     * @return list<BlockSet>
     */
    public function sets(): array
    {
        return BlockSet::cases();
    }

    /** Bir içerikte en çok kaç kez kullanılabilir; null = sınırsız. */
    public function maxPerContent(): ?int
    {
        return null;
    }

    /**
     * Tam şema: bloğa özgü alanlar + her blokta ortak görünüm alanları.
     *
     * @return list<BlockField>
     */
    public function schema(): array
    {
        return [...$this->fields(), ...$this->commonFields()];
    }

    /** @return list<BlockField> */
    private function commonFields(): array
    {
        return [
            BlockField::text('anchor', max: 60),
            BlockField::select('background', ['default', 'muted', 'brand', 'dark'], default: 'default'),
            BlockField::select('spacing', ['sm', 'md', 'lg'], default: 'md'),
            BlockField::dateTime('visible_from'),
            BlockField::dateTime('visible_until'),
        ];
    }

    /**
     * Laravel doğrulama kuralları (alan yoluna göre).
     *
     * @param  array<string, mixed>  $state  Doğrulanacak veri: koşullu kurallar için.
     * @return array<string, list<mixed>>
     */
    public function rules(array $state = []): array
    {
        $rules = [];

        foreach ($this->schema() as $field) {
            $rules = [...$rules, ...$field->rules()];
        }

        $rules['anchor'][] = 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

        // Bitiş, yalnız başlangıç da verilmişse onunla karşılaştırılır.
        if (filled($state['visible_from'] ?? null)) {
            $rules['visible_until'][] = 'after:visible_from';
        }

        return $rules;
    }

    /**
     * Bloğun verisini doğrular ve normalleştirir: bilinmeyen anahtarlar atılır, eksik alanlar
     * varsayılanla dolar (varsayılan doğrulamadan önce uygulanır), zengin metin temizlenir.
     *
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $state): array
    {
        $input = [...$this->defaults(), ...$state];
        $validated = Validator::make($input, $this->rules($input))->validate();

        return $this->normalize($this->schema(), $validated);
    }

    /**
     * Alan varsayılanları (yalnız tanımlı olanlar).
     *
     * @return array<string, mixed>
     */
    public function defaults(): array
    {
        $defaults = [];

        foreach ($this->schema() as $field) {
            if ($field->default !== null) {
                $defaults[$field->name] = $field->default;
            }
        }

        return $defaults;
    }

    /**
     * Arama dizini için düz metin.
     *
     * @param  array<string, mixed>  $state
     */
    public function searchText(array $state): string
    {
        return trim(implode(' ', $this->collectText($this->textSchema(), $state, markdown: false)));
    }

    /**
     * Markdown ikizi (GEO) için blok içeriği. Veriyi kayıtlardan alan bloklar (SSS, plan, karşılaştırma, modül, yazı,
     * iletişim, künye) bu yöntemi ezer ve HTML bölümüyle aynı veriyi, bağlamın diliyle verir.
     *
     * @param  array<string, mixed>  $state
     */
    public function markdown(array $state, SiteContext $context): string
    {
        return trim(implode("\n\n", $this->collectText($this->textSchema(), $state, markdown: true)));
    }

    /**
     * Arama metnine ve Markdown ikizine giren alanlar; varsayılan: tüm şema. İç değer taşıyan bloklar daraltır.
     *
     * @return list<BlockField>
     */
    protected function textSchema(): array
    {
        // Yalnız bloğa özgü alanlar: ortak görünüm alanları (`anchor` gibi iç bağ kimliği) metne girmez.
        return $this->fields();
    }

    /**
     * Sayfanın yapısal veri grafiğine katkı (örn. SSS sayfası düğümü).
     *
     * @param  array<string, mixed>  $state
     * @return list<array<string, mixed>>
     */
    public function jsonLd(array $state, SiteContext $context): array
    {
        return [];
    }

    /**
     * Doğrulanmış veriyi alan türüne göre temizler (zengin metin) ve alt alanlara iner.
     *
     * @param  list<BlockField>  $fields
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalize(array $fields, array $values): array
    {
        $clean = [];

        foreach ($fields as $field) {
            if (! array_key_exists($field->name, $values)) {
                continue;
            }

            $value = $values[$field->name];

            $clean[$field->name] = match (true) {
                $field->type === FieldType::RichText && is_string($value) => app(RichTextSanitizer::class)->clean($value),
                $field->type === FieldType::Text && is_string($value) => trim($value),
                $field->type === FieldType::Repeater && is_array($value) => array_values(array_map(
                    fn (array $row): array => $this->normalize($field->children, $row),
                    array_filter($value, 'is_array'),
                )),
                default => $value,
            };
        }

        return $clean;
    }

    /**
     * Metinsel alanlardan sıralı metin parçaları toplar.
     *
     * @param  list<BlockField>  $fields
     * @param  array<string, mixed>  $values
     * @return list<string>
     */
    private function collectText(array $fields, array $values, bool $markdown): array
    {
        $parts = [];

        foreach ($fields as $field) {
            $value = Arr::get($values, $field->name);

            if (! $field->type->isTextual() || blank($value)) {
                continue;
            }

            $parts = [...$parts, ...match ($field->type) {
                FieldType::RichText => [$markdown ? HtmlText::markdown((string) $value) : HtmlText::plain((string) $value)],
                FieldType::StringList => $markdown ? ['- '.implode("\n- ", (array) $value)] : array_map(static fn (mixed $item): string => (string) $item, array_values((array) $value)),
                FieldType::Repeater => $this->repeaterText($field, (array) $value, $markdown),
                default => [$markdown && in_array($field->name, ['title', 'heading', 'headline'], true) ? '## '.$value : (string) $value],
            }];
        }

        return $parts;
    }

    /**
     * @param  array<int, mixed>  $rows
     * @return list<string>
     */
    private function repeaterText(BlockField $field, array $rows, bool $markdown): array
    {
        $lines = [];

        foreach ($rows as $row) {
            $text = $this->collectText($field->children, (array) $row, markdown: false);

            if ($text !== []) {
                $lines[] = $markdown ? '- '.implode(': ', $text) : implode(' ', $text);
            }
        }

        return $markdown && $lines !== [] ? [implode("\n", $lines)] : $lines;
    }
}
