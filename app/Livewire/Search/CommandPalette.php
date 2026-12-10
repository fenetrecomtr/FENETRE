<?php

namespace App\Livewire\Search;

use App\Models\Dashboard\SearchDocument;
use App\Models\User;
use App\Services\Search\Panel\Commands\PaletteCommandRegistry;
use App\Services\Search\Panel\PaletteCatalog;
use App\Services\Search\Panel\PanelSearch;
use App\Services\Search\Panel\RecentRecordTracker;
use App\Services\Search\Panel\SearchHit;
use App\Services\Search\Panel\SearchQuery;
use App\Services\Search\Panel\SearchResults;
use App\Services\Search\SearchEntityType;
use Filament\Notifications\Notification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Lang;
use Livewire\Component;
use Throwable;

/**
 * Panel komut paleti (Ctrl/Cmd+K). Açık/kapalı durumu, klavye gezintisi ve odak yönetimi Alpine tarafındadır
 * (`resources/js/panel/modules/search.js`); bu bileşen yalnız sorguyu çözer ve bölümleri üretir:
 *
 *  - Son Kayıtlar (boş sorguda), Eylemler, Gezinme, Ayarlar (bellekte süzülür) ve Kayıtlar (arama dizini).
 *  - Önek işleçleri: `>` eylem, `/` gezinme, `@` müşteri, `#` bilet, `!` lisans.
 *
 * Her bölüm ayrı hata yalıtımındadır (bir bölüm çökerse diğerleri görünür). Tüm yetki kararları sunucudadır:
 * istemci yalnız sorgu metni ve seçilen kaydın (tür, `public_id`) çifti gönderir; adres sunucuda üretilir.
 */
class CommandPalette extends Component
{
    /** Kullanıcının yazdığı ham metin (işleç dahil). */
    public string $query = '';

    /**
     * Palet bir kez açıldı mı? Açılana kadar hiçbir bölüm hesaplanmaz: sayfa yüklenirken ve palet kapalıyken
     * "son kayıtlar"/katalog/arama sorguları çalışmaz ve oran sınırı sayacı tüketilmez.
     */
    public bool $activated = false;

    /** Palet ilk kez açılırken Alpine tarafından çağrılır; bölümler bu andan sonra hesaplanır. */
    public function activate(): void
    {
        $this->activated = true;
    }

    /** Bir kaydı açar: erişim yeniden doğrulanır, "Son Kayıtlar"a yazılır ve sayfaya yönlendirilir. */
    public function open(string $type, string $publicId): void
    {
        $this->skipRender();

        $entity = SearchEntityType::tryFrom($type);
        $user = auth()->user();

        if ($entity === null || ! $user instanceof User) {
            return;
        }

        $url = app(PanelSearch::class)->visibleUrls($user, $entity, [$publicId])[$publicId] ?? null;

        if ($url === null) {
            return;
        }

        $this->remember($type, $publicId);
        $this->redirect($url, navigate: true);
    }

    /** Bir kayıt seçildiğinde "Son Kayıtlar"a yazar. İstemci yalnız (tür, kimlik) gönderir; erişim yeniden doğrulanır. */
    public function remember(string $type, string $publicId): void
    {
        $this->skipRender();

        $user = auth()->user();
        $entity = SearchEntityType::tryFrom($type);

        if (! $user instanceof User || $entity === null) {
            return;
        }

        if (app(PanelSearch::class)->visibleUrls($user, $entity, [$publicId]) === []) {
            return;
        }

        $document = SearchDocument::query()->where('entity_type', $entity->value)->where('entity_public_id', $publicId)
            ->orderByRaw('locale = ? desc', [app()->getLocale()])->first();

        if ($document !== null) {
            app(RecentRecordTracker::class)->touch($user, $entity, $publicId, $document->title, $document->subtitle);
        }
    }

    /** Paletin tanıdığı (adlandırılmış) komutu çalıştırır. Bilinmeyen ad yok sayılır. */
    public function runCommand(string $command): void
    {
        $this->skipRender();

        $user = auth()->user();

        if ($command === PaletteCommandRegistry::COMMAND_NOTIFICATIONS_READ && $user instanceof User) {
            $user->unreadNotifications()->update(['read_at' => now()]);

            Notification::make()->success()->title(__('search_panel.notifications_marked'))->send();
        }
    }

    public function render(): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $query = SearchQuery::parse($this->query);
        $sections = [];

        if (! $this->activated) {
            return view('livewire.search.command-palette', [
                'sections' => array_fill_keys(['recent', 'actions', 'navigation', 'settings', 'records'], ['items' => [], 'error' => false, 'notice' => null]),
                'parsed' => $query,
                'isEmpty' => false,
                'canSearch' => true,
            ]);
        }

        // Katalog (eylem/gezinme/ayar) tek çağrıda üretilir; her bölüm için baştan hesaplanmaz.
        $catalog = $this->catalog($user, $query);

        foreach (['recent', 'actions', 'navigation', 'settings', 'records'] as $section) {
            $sections[$section] = $catalog[$section] ?? $this->section($section, $user, $query);
        }

        return view('livewire.search.command-palette', [
            'sections' => $sections,
            'parsed' => $query,
            'isEmpty' => collect($sections)->every(fn (array $section): bool => $section['items'] === [] && ! $section['error']),
            'canSearch' => $query->isSearchable() || $query->term === '',
        ]);
    }

    /**
     * Bir bölümün içeriği; hata o bölümde kalır.
     *
     * @return array{items: list<mixed>, error: bool, notice: ?string}
     */
    private function section(string $name, User $user, SearchQuery $query): array
    {
        try {
            return match ($name) {
                'recent' => ['items' => $query->term === '' && $query->operator === '' ? app(RecentRecordTracker::class)->recent($user) : [], 'error' => false, 'notice' => null],
                default => $this->records($user, $query),
            };
        } catch (Throwable $exception) {
            report($exception);

            return ['items' => [], 'error' => true, 'notice' => null];
        }
    }

    /**
     * Eylemler, Gezinme ve Ayarlar bölümleri (bellekte süzülen katalog); hata üç bölümde birden gösterilir, Son Kayıtlar
     * ve Kayıtlar etkilenmez.
     *
     * @return array<string, array{items: list<mixed>, error: bool, notice: ?string}>
     */
    private function catalog(User $user, SearchQuery $query): array
    {
        try {
            return array_map(
                fn (array $items): array => ['items' => $items, 'error' => false, 'notice' => null],
                app(PaletteCatalog::class)->sections($user, $query),
            );
        } catch (Throwable $exception) {
            report($exception);

            $failed = ['items' => [], 'error' => true, 'notice' => null];

            return ['actions' => $failed, 'navigation' => $failed, 'settings' => $failed];
        }
    }

    /** @return array{items: list<array{type: SearchEntityType, hits: list<SearchHit>}>, error: bool, notice: ?string} */
    private function records(User $user, SearchQuery $query): array
    {
        if (! $query->showsSection('records')) {
            return ['items' => [], 'error' => false, 'notice' => null];
        }

        /** @var SearchResults $results */
        $results = app(PanelSearch::class)->search($user, $query, (int) config('panel.search.limit_per_group', 6));

        return [
            'items' => array_values(collect($results->groups)->map(fn (array $hits, string $type): array => ['type' => SearchEntityType::from($type), 'hits' => $hits])->all()),
            'error' => false,
            'notice' => $results->rateLimited ? Lang::string('search_panel.notices.rate_limited') : ($results->degraded ? Lang::string('search_panel.notices.degraded') : null),
        ];
    }
}
