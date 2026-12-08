<?php

namespace App\Http\Controllers\DesignSystem;

use App\Http\Controllers\Controller;
use App\Support\DesignSystem\Catalog\ComponentCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Bileşen dizini (JS'siz arama: `?q=`), bileşen sayfaları, yazım/bileşen kuralları sayfası ve makine okunur manifest. */
final class ComponentCatalogController extends Controller
{
    use RendersStyleguide;

    /** Parçacığın kendi sayfasını seçen `view` sorgu değeri. */
    public const USAGE_VIEW = 'usage';

    /** Dizinin durum süzgeci değerleri (`?status=`). */
    public const STATUS_FILTERS = ['stable', 'reserve'];

    /** Kullanım raporunun süzgeç ve sıralama değerleri (`?filter=`, `?sort=`). */
    public const REPORT_FILTERS = ['all', 'mismatch', 'unused'];

    public const REPORT_SORTS = ['name', 'status', 'files'];

    public function __construct(private readonly ComponentCatalog $catalog) {}

    public function index(Request $request): Response
    {
        $langQuery = $this->applyLanguage($request);
        $raw = $request->query('q');
        $query = is_string($raw) ? trim(Str::limit($raw, 60, '')) : '';
        $status = $this->choice($request, 'status', self::STATUS_FILTERS);
        $families = $this->catalog->index($query, $status);

        $groups = [];

        foreach (ComponentCatalog::CATEGORIES as $category) {
            $rows = array_values(array_filter($families, fn (array $row): bool => $row['category'] === $category));

            if ($rows !== []) {
                $groups[$category] = $rows;
            }
        }

        return $this->respond('ds.styleguide.components', [
            ...$this->shared('components', $langQuery),
            'query' => $query,
            'status' => $status,
            'groups' => $groups,
        ]);
    }

    public function show(Request $request, string $family): Response
    {
        $langQuery = $this->applyLanguage($request);
        $view = $request->query('view');

        // Tanımsız `view` değeri sessizce yok sayılmaz: yalnız parçacık görünümü vardır.
        abort_if($view !== null && $view !== self::USAGE_VIEW, 404);

        // `?view=usage`: aynı parçacık dosyası katalog çerçevesi olmadan, kendi sayfasında çizilir.
        if ($view === self::USAGE_VIEW) {
            $snippet = $this->catalog->standaloneSnippet($family) ?? abort(404);

            return $this->respond('ds.styleguide.usage', [...$this->shared('components', $langQuery), ...$snippet]);
        }

        $data = $this->catalog->family($family, $this->shared(null, $langQuery));

        abort_if($data === null, 404);

        return $this->respond('ds.styleguide.component', [...$this->shared('components', $langQuery), ...$data]);
    }

    public function guidelines(Request $request): Response
    {
        $langQuery = $this->applyLanguage($request);
        $filter = $this->choice($request, 'filter', self::REPORT_FILTERS) ?? 'all';
        $sort = $this->choice($request, 'sort', self::REPORT_SORTS) ?? 'name';

        return $this->respond('ds.styleguide.guidelines', [
            ...$this->shared('guidelines', $langQuery),
            'report' => $this->catalog->report($filter, $sort),
            'reportFilter' => $filter,
            'reportSort' => $sort,
            'changelog' => $this->catalog->changelog(),
            'choices' => $this->catalog->choices(),
        ]);
    }

    /** Tüm bileşen sözleşmeleri JSON olarak (araçlar, testler ve AI agent'lar için). */
    public function manifest(): JsonResponse
    {
        return response()->json($this->catalog->export(), options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Sorgudaki değer izinli listedeyse o, değilse null (dizi ya da bilinmeyen değer sessizce yok sayılır; süzgeç değeri varsayılana döner).
     *
     * @param  list<string>  $allowed
     */
    private function choice(Request $request, string $name, array $allowed): ?string
    {
        $value = $request->query($name);

        return is_string($value) && in_array($value, $allowed, true) ? $value : null;
    }
}
