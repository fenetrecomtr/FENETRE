<?php

namespace App\Support\Pwa;

use App\Models\PwaAsset;
use App\Settings\GeneralSettings;
use App\Settings\PwaSettings;
use App\Site\Routing\SiteUrlPolicy;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Web uygulaması manifest'ini (W3C) yüzeye göre üretir. Marka ve renk ayarlardan, dil sitenin adres şemasından gelir; tüm
 * adresler kök-görelidir. Manifest oturumsuz sunulduğu için kullanıcı diline değil sitenin ana diline göredir.
 */
final class ManifestBuilder
{
    public function __construct(
        private readonly GeneralSettings $general,
        private readonly PwaSettings $settings,
        private readonly BuildFingerprint $fingerprint,
        private readonly SiteUrlPolicy $policy,
        private readonly SiteThemeColor $siteThemeColor,
    ) {}

    /** @return array<string, mixed> */
    public function build(PwaSurface $surface): array
    {
        $locale = $this->policy->defaultLocale();
        $version = $this->fingerprint->iconVersion();

        $manifest = [
            'id' => $surface->id(),
            'name' => $this->name($surface, $locale),
            'short_name' => $this->shortName(),
            'description' => $this->settings->description,
            'lang' => $locale,
            'dir' => 'ltr',
            'start_url' => $surface->startUrl(),
            'scope' => $surface->scope(),
            'display' => $this->settings->display,
            'display_override' => $this->displayOverride(),
            'theme_color' => $surface === PwaSurface::Site ? $this->siteThemeColor->resolve() : $this->settings->theme_color,
            'background_color' => $this->settings->background_color,
            'categories' => array_values($this->settings->categories),
            'prefer_related_applications' => false,
            'icons' => $this->icons($version),
            'shortcuts' => $surface === PwaSurface::Admin ? $this->shortcuts($version, $locale) : [],
            'screenshots' => $this->screenshots(),
        ];

        if ($surface === PwaSurface::Admin) {
            $manifest['launch_handler'] = ['client_mode' => ['navigate-existing', 'auto']];
        }

        return array_filter($manifest, fn (mixed $value): bool => $value !== null && $value !== '' && $value !== []);
    }

    private function name(PwaSurface $surface, string $locale): string
    {
        return $surface === PwaSurface::Admin
            ? $this->general->site_name.' '.__('pwa.admin_suffix', [], $locale)
            : $this->general->site_name;
    }

    /** Ana ekran etiketi: ayar ya da marka adı; en çok 12 karakter. */
    public function shortName(): string
    {
        return Str::limit($this->settings->short_name ?: $this->general->brand_name, 12, '');
    }

    /** @return list<string> */
    private function displayOverride(): array
    {
        $modes = $this->settings->window_controls_overlay ? ['window-controls-overlay'] : [];
        $modes[] = 'standalone';
        $modes[] = 'minimal-ui';

        // Ayarlanan görüntüleme kipi her zaman yedek olarak dizide kalır.
        return array_values(array_unique([...$modes, $this->settings->display]));
    }

    /** @return list<array<string, string>> */
    private function icons(string $version): array
    {
        return array_map(function (array $icon) use ($version): array {
            $size = IconSet::definition($icon['name'])['size'];

            return [
                'src' => route('pwa.icon', ['version' => $version, 'name' => $icon['name']], false),
                'sizes' => $size.'x'.$size,
                'type' => 'image/png',
                'purpose' => $icon['purpose'],
            ];
        }, IconSet::manifestIcons());
    }

    /** @return list<array<string, mixed>> */
    private function shortcuts(string $version, string $locale): array
    {
        $icon = [[
            'src' => route('pwa.icon', ['version' => $version, 'name' => 'icon-96.png'], false),
            'sizes' => '96x96',
            'type' => 'image/png',
        ]];

        return array_map(fn (array $shortcut): array => [
            'name' => ShortcutCatalog::label($shortcut['key'], $locale),
            'url' => $shortcut['url'].(str_contains($shortcut['url'], '?') ? '&' : '?').'source=shortcut',
            'icons' => $icon,
        ], ShortcutCatalog::resolve(array_values(array_filter($this->settings->shortcuts, is_string(...)))));
    }

    /** @return list<array<string, string>> */
    private function screenshots(): array
    {
        $asset = PwaAsset::query()->where('key', PwaAsset::KEY)->first();

        if ($asset === null) {
            return [];
        }

        return array_values($asset->getMedia(PwaAsset::COLLECTION_SCREENSHOTS)
            ->map(fn (Media $media): ?array => $this->screenshot($media))
            ->filter()
            ->all());
    }

    /** @return array<string, string>|null */
    private function screenshot(Media $media): ?array
    {
        $dimensions = is_file($media->getPath()) ? @getimagesize($media->getPath()) : false;

        if ($dimensions === false) {
            return null;
        }

        return array_filter([
            'src' => parse_url($media->getUrl(), PHP_URL_PATH) ?: null,
            'sizes' => $dimensions[0].'x'.$dimensions[1],
            'type' => $media->mime_type,
            'form_factor' => $dimensions[0] >= $dimensions[1] ? 'wide' : 'narrow',
            'label' => $media->getCustomProperty('label') ?: null,
        ]);
    }
}
