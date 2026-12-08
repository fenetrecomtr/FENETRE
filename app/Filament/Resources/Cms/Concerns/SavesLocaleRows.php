<?php

namespace App\Filament\Resources\Cms\Concerns;

use App\Enums\Cms\PublishStatus;
use App\Enums\Cms\RevisionEvent;
use App\Filament\Forms\Cms\SeoState;
use App\Models\Cms\ContentTranslation;
use App\Models\Cms\Contracts\PublishableContent;
use App\Site\Publishing\RevisionRecorder;
use App\Site\Routing\SlugGuard;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use LogicException;

/**
 * Dil başına satır tutan içerikler (sayfa, yazı) için form <-> veritabanı köprüsü.
 *
 * Form durumunda `translations.{dil}.*` alanları ve `seo.{dil}.*` alanları bulunur; bunlar ana kayıtla birlikte
 * tek işlemde dil satırlarına ve `seo_meta` satırlarına yazılır. Boş bırakılan yeni dil için satır açılmaz;
 * sürüm numarası (`lock_version`) formla birlikte gelir ve başkası araya girdiyse kayıt reddedilir.
 */
trait SavesLocaleRows
{
    use GuardsContentErrors;

    /**
     * Dil satırında düzenlenen alanlar (başlık, slug ve bloklar dahil).
     *
     * @return list<string>
     */
    abstract protected function contentFields(): array;

    /** Dil satırının başlık alanı (sayfa/yazı `title`; katalog profili `headline`). */
    protected function titleField(): string
    {
        return 'title';
    }

    /** Düzenlenen kayıt; dil satırı tutan (yayımlanabilir) içerik olmak zorundadır. */
    protected function contentRecord(): Model&PublishableContent
    {
        $record = $this->getRecord();

        return $record instanceof PublishableContent
            ? $record
            : throw new LogicException('Kayıt yayımlanabilir bir içerik değil.');
    }

    /**
     * Düzenleme formunun ilk durumu: her dil için satır (yoksa boş), SEO ve ek alanlar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function withLocaleState(Model&PublishableContent $record, array $data): array
    {
        $record->loadMissing('seo');
        $rows = $record->translations()->get()->filter(fn (Model $row): bool => $row instanceof ContentTranslation)->keyBy('locale');
        $state = [];

        foreach (array_keys(config('locales.supported')) as $locale) {
            $row = $rows->get($locale);
            $state[$locale] = ['lock_version' => $row?->lock_version];

            foreach ($this->contentFields() as $field) {
                $state[$locale][$field] = $field === 'blocks' ? ($row->blocks ?? []) : ($row?->{$field});
            }
        }

        $data['translations'] = $state;
        $data['seo'] = SeoState::fill($record);

        return $data;
    }

    /**
     * Dil satırlarını ve SEO'yu yazar. Ana kaydın kendi alanları çağıran tarafından önceden kaydedilmiş olmalıdır.
     *
     * @param  array<string, array<string, mixed>>  $rows
     * @param  array<string, array<string, mixed>>  $seo
     */
    protected function persistLocaleState(Model&PublishableContent $record, array $rows, array $seo): void
    {
        foreach (array_keys(config('locales.supported')) as $locale) {
            $this->persistRow($record, $locale, $rows[$locale] ?? []);
        }

        SeoState::persist($record, $seo);
    }

    /** @param  array<string, mixed>  $input */
    private function persistRow(Model&PublishableContent $record, string $locale, array $input): void
    {
        $titleField = $this->titleField();
        $title = trim((string) ($input[$titleField] ?? ''));
        $row = $record->translations()->where('locale', $locale)->lockForUpdate()->first();

        if ($row === null) {
            if ($title === '') {
                return;
            }

            $row = $record->translations()->make(['locale' => $locale, 'status' => PublishStatus::Draft]);
        }

        if (! $row instanceof ContentTranslation) {
            throw new LogicException('İçerik dil satırı oluşturulamadı.');
        }

        if ($row->exists) {
            $row->assertFresh(filled($input['lock_version'] ?? null) ? (int) $input['lock_version'] : null);
        }

        $attributes = [$titleField => $title === '' ? $row->displayTitle() : $title];

        foreach (array_diff($this->contentFields(), [$titleField]) as $field) {
            $attributes[$field] = match ($field) {
                'slug' => $this->slugFor($input, $title, $locale),
                'blocks' => $this->blocksFrom($input['blocks'] ?? []),
                'features' => $this->featuresFrom($input['features'] ?? []),
                default => filled($input[$field] ?? null) ? trim((string) $input[$field]) : null,
            };
        }

        $row->fill($attributes);

        if ($row->exists && ! $row->isDirty()) {
            return;
        }

        $row->save();
        app(RevisionRecorder::class)->record($record, $row, RevisionEvent::Saved);
    }

    /** @param  array<string, mixed>  $input */
    private function slugFor(array $input, string $title, string $locale): string
    {
        $slug = trim((string) ($input['slug'] ?? ''));

        return $slug !== '' ? $slug : app(SlugGuard::class)->slugify($title, $locale);
    }

    /**
     * Oluşturucu durumunu (kimlik anahtarlı) sıralı bloklara çevirir.
     *
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function blocksFrom(mixed $state): array
    {
        return collect(Arr::wrap($state))
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['type'] ?? null))
            ->map(fn (array $item): array => ['type' => (string) $item['type'], 'data' => (array) ($item['data'] ?? [])])
            ->values()
            ->all();
    }

    /**
     * Özellik tekrarlayıcısını (başlık + metin) temiz listeye çevirir; başlıksız satırlar atılır.
     *
     * @return list<array{title: string, text: string}>
     */
    private function featuresFrom(mixed $state): array
    {
        return collect(Arr::wrap($state))
            ->filter(fn (mixed $item): bool => is_array($item) && filled($item['title'] ?? null))
            ->map(fn (array $item): array => ['title' => trim((string) $item['title']), 'text' => trim((string) ($item['text'] ?? ''))])
            ->values()
            ->all();
    }
}
