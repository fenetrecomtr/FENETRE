<?php

namespace App\Http\Controllers\DesignSystem;

use App\Http\Controllers\Controller;
use App\Support\DesignSystem\Catalog\SpecimenLibrary;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Section'ların katalog çerçevesi olmadan tam genişlik önizlemesi (`?width=` ile sabit genişlikte çerçeve), örnek görseller ve
 * tarayıcı testlerinin kullandığı uzun sözcük sayfası.
 */
final class PreviewController extends Controller
{
    use RendersStyleguide;

    /** Çerçeveli önizleme genişlikleri (piksel): telefon, tablet, masaüstü. */
    public const WIDTHS = [360, 768, 1280];

    /** Örnek görseller (`resources/views/ds/styleguide/media/<ad>.svg`): marka ve metin içermeyen açık tonlu çizimler. */
    public const MEDIA = ['dashboard', 'list', 'detail', 'portrait'];

    public function section(Request $request, SpecimenLibrary $specimens, string $section): Response
    {
        $example = $specimens->page('sections')[$section] ?? abort(404);
        $langQuery = $this->applyLanguage($request);
        $width = $request->integer('width');

        abort_if($width !== 0 && ! in_array($width, self::WIDTHS, true), 404);

        View::share('sgPage', 'sections');
        $data = $this->shared('sections', $langQuery);

        return $this->respond('ds.styleguide.preview', [
            ...$data,
            'section' => $section,
            'title' => (string) __('ds_styleguide.groups.sections.'.$section),
            'components' => $example['names'],
            'width' => $width === 0 ? null : $width,
            'stage' => $width === 0 ? $specimens->stage('sections', $section, $data) : null,
        ]);
    }

    public function media(string $name): BinaryFileResponse
    {
        abort_unless(in_array($name, self::MEDIA, true), 404);

        return response()->file(resource_path("views/ds/styleguide/media/{$name}.svg"), [
            'Content-Type' => 'image/svg+xml',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function longWords(Request $request): Response
    {
        $langQuery = $this->applyLanguage($request);

        return $this->respond('ds.styleguide.long-words', $this->shared(null, $langQuery));
    }
}
