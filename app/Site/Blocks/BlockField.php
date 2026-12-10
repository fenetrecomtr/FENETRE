<?php

namespace App\Site\Blocks;

use App\Site\Blocks\Rules\SafeUrl;
use App\Support\Media\MediaFolders;
use Illuminate\Validation\Rule;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Bir blok alanının veri şeması. Editör formu, doğrulama ve metin çıkarımı aynı tanımdan türer.
 * Alan etiketleri `lang/*` altında `cms_panel.block_fields.{ad}` anahtarlarından okunur.
 */
final readonly class BlockField
{
    /**
     * @param  array<string|int, string>  $options  Seçenek listesi (`select`); doğrulama yalnız bu değerleri kabul eder.
     * @param  list<BlockField>  $children  Alt alanlar (`repeater`).
     * @param  array<string, mixed>  $extra  Türe özgü ek bilgi (`exists` kuralı, en çok metin uzunluğu...).
     */
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $required = false,
        public array $options = [],
        public array $children = [],
        public ?int $min = null,
        public ?int $max = null,
        public mixed $default = null,
        public array $extra = [],
    ) {}

    public static function text(string $name, bool $required = false, int $max = 255): self
    {
        return new self($name, FieldType::Text, $required, max: $max);
    }

    public static function textarea(string $name, bool $required = false, int $max = 2000): self
    {
        return new self($name, FieldType::Textarea, $required, max: $max);
    }

    public static function richText(string $name, bool $required = false): self
    {
        return new self($name, FieldType::RichText, $required, max: 65000);
    }

    public static function url(string $name, bool $required = false): self
    {
        return new self($name, FieldType::Url, $required, max: 2048);
    }

    public static function email(string $name, bool $required = false): self
    {
        return new self($name, FieldType::Email, $required, max: 254);
    }

    public static function icon(string $name, bool $required = false): self
    {
        return new self($name, FieldType::Icon, $required);
    }

    public static function toggle(string $name, bool $default = false): self
    {
        return new self($name, FieldType::Toggle, default: $default);
    }

    /** @param  list<string>  $options */
    public static function select(string $name, array $options, bool $required = false, ?string $default = null): self
    {
        return new self($name, FieldType::Select, $required, $options, default: $default);
    }

    public static function number(string $name, int $min, int $max, bool $required = false, ?int $default = null): self
    {
        return new self($name, FieldType::Number, $required, min: $min, max: $max, default: $default);
    }

    public static function media(string $name, bool $required = false): self
    {
        return new self($name, FieldType::Media, $required);
    }

    /** İndirilebilir belge: yalnız belge koleksiyonundaki medya kütüphanesi kaydı seçilebilir. */
    public static function document(string $name, bool $required = false): self
    {
        return new self($name, FieldType::Document, $required);
    }

    /** @param  string  $exists  Laravel `exists` kuralı gövdesi (`tablo,kolon`). */
    public static function reference(string $name, string $exists, bool $required = false): self
    {
        return new self($name, FieldType::Reference, $required, extra: ['exists' => $exists]);
    }

    /** @param  string  $exists  Laravel `exists` kuralı gövdesi (`tablo,kolon`). */
    public static function referenceList(string $name, string $exists, int $max = 50): self
    {
        return new self($name, FieldType::ReferenceList, max: $max, extra: ['exists' => $exists]);
    }

    public static function stringList(string $name, bool $required = false, int $max = 20, int $itemMax = 160): self
    {
        return new self($name, FieldType::StringList, $required, min: $required ? 1 : null, max: $max, extra: ['item_max' => $itemMax]);
    }

    public static function dateTime(string $name): self
    {
        return new self($name, FieldType::DateTime);
    }

    /** @param  list<BlockField>  $children */
    public static function repeater(string $name, array $children, int $min = 0, int $max = 20): self
    {
        return new self($name, FieldType::Repeater, required: $min > 0, children: $children, min: $min, max: $max);
    }

    /**
     * Laravel doğrulama kuralları; anahtar tam yoldur (`items.*.title`).
     *
     * @return array<string, list<mixed>>
     */
    public function rules(string $prefix = ''): array
    {
        $path = $prefix.$this->name;
        $rules = [$path => [$this->required ? 'required' : 'nullable', ...$this->typeRules()]];

        return match ($this->type) {
            FieldType::StringList => [...$rules, $path.'.*' => ['string', 'max:'.($this->extra['item_max'] ?? 160)]],
            FieldType::ReferenceList => [...$rules, $path.'.*' => ['integer', 'min:1', 'exists:'.$this->extra['exists']]],
            FieldType::Repeater => $this->repeaterRules($rules, $path),
            default => $rules,
        };
    }

    /**
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, list<mixed>>
     */
    private function repeaterRules(array $rules, string $path): array
    {
        foreach ($this->children as $child) {
            $rules = [...$rules, ...$child->rules($path.'.*.')];
        }

        return $rules;
    }

    /** @return list<mixed> */
    private function typeRules(): array
    {
        return match ($this->type) {
            FieldType::Text, FieldType::Textarea, FieldType::RichText => ['string', 'max:'.$this->max],
            FieldType::Url => ['string', 'max:'.$this->max, new SafeUrl],
            FieldType::Email => ['string', 'max:'.$this->max, 'email'],
            FieldType::Icon => ['string', 'regex:/^heroicon-[a-z]-[a-z0-9-]+$/'],
            FieldType::Toggle => ['boolean'],
            FieldType::Select => ['string', 'in:'.implode(',', $this->options)],
            FieldType::Number => ['integer', 'min:'.$this->min, 'max:'.$this->max],
            // Yalnız genel site kütüphanesi koleksiyonları: özel destek ekleri blok verisine bağlanamaz; görsel alanı belge, belge alanı görsel seçemez.
            FieldType::Media => ['integer', 'min:1', Rule::exists(Media::class, 'id')->whereIn('collection_name', MediaFolders::imageCollections())],
            FieldType::Document => ['integer', 'min:1', Rule::exists(Media::class, 'id')->where('collection_name', MediaFolders::DOCUMENT_COLLECTION)],
            FieldType::Reference => ['integer', 'min:1', 'exists:'.$this->extra['exists']],
            FieldType::DateTime => ['date'],
            FieldType::ReferenceList, FieldType::StringList, FieldType::Repeater => $this->listRules(),
        };
    }

    /** @return list<string> */
    private function listRules(): array
    {
        $rules = ['array'];

        if ($this->min !== null && $this->min > 0) {
            $rules[] = 'min:'.$this->min;
        }

        if ($this->max !== null) {
            $rules[] = 'max:'.$this->max;
        }

        return $rules;
    }
}
