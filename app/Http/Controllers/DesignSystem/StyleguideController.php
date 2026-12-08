<?php

namespace App\Http\Controllers\DesignSystem;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;

/**
 * Tasarım sistemi stil rehberi: token'lar, bileşen örnekleri, section galerisi ve ölçek kanıtı.
 *
 * Yalnız geliştirme ortamında kayıtlıdır (`routes/web/design-system.php`).
 */
final class StyleguideController extends Controller
{
    use RendersStyleguide;

    /** Örnek sayfaları: adres => başlık çeviri anahtarı (menü sırası bu sıradır). */
    public const PAGES = [
        'tokens' => 'ds_styleguide.pages.tokens',
        'primitives' => 'ds_styleguide.pages.primitives',
        'data' => 'ds_styleguide.pages.data',
        'navigation' => 'ds_styleguide.pages.navigation',
        'overlays' => 'ds_styleguide.pages.overlays',
        'layout' => 'ds_styleguide.pages.layout',
        'sections' => 'ds_styleguide.pages.sections',
        'scale' => 'ds_styleguide.pages.scale',
    ];

    /** Arayüz dilini seçen sorgu parametresi. */
    public const LOCALE_QUERY = 'lang';

    public function __invoke(Request $request, ?string $page = null): Response
    {
        abort_if($page !== null && ! array_key_exists($page, self::PAGES), 404);

        $langQuery = $this->applyLanguage($request);

        // Örnek blokları "Kodu Göster" kaynağını bu sayfadan okur.
        View::share('sgPage', $page);

        return $this->respond('ds.styleguide.'.($page ?? 'index'), $this->shared($page, $langQuery));
    }
}
