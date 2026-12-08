<?php

namespace App\Filament\Pages\Api;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Services\Api\ApiScope;
use App\Services\Api\OpenApiBuilder;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Geliştirici: API genel bakış. Taban adres, belge indirme bağlantısı, kapsam kataloğu ve uç listesi
 * (OpenAPI üreticisiyle aynı kaynaktan; belgeyle kayma olmaz). Salt okunur bilgi sayfasıdır.
 */
class ApiOverview extends Page
{
    use AuthorizesByPermission;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCodeBracket;

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'developer/api';

    protected static function requiredPermission(): Permission
    {
        return Permission::ApiTokensView;
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('navigation.developer');
    }

    public static function getNavigationLabel(): string
    {
        return __('api.overview.navigation');
    }

    public function getTitle(): string|Htmlable
    {
        return __('api.overview.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('api.overview.sections.base'))->schema([
                Html::make(fn (): HtmlString => new HtmlString(
                    '<p><code>'.e(url('/api/v1')).'</code></p><p><a class="text-primary-600 underline" href="'.e(url('/api/v1/openapi.json')).'" target="_blank" rel="noopener">'.e(__('api.overview.download')).'</a></p>',
                )),
            ]),
            Section::make(__('api.overview.sections.scopes'))->schema([
                Html::make(fn (): HtmlString => new HtmlString($this->scopesTable())),
            ]),
            Section::make(__('api.overview.sections.endpoints'))->schema([
                Html::make(fn (): HtmlString => new HtmlString($this->endpointsTable())),
            ]),
        ]);
    }

    private function scopesTable(): string
    {
        $rows = '';

        foreach (ApiScope::cases() as $scope) {
            $rows .= '<tr><td class="py-1 pe-4"><code>'.e($scope->value).'</code></td><td class="py-1">'.e($scope->label()).'</td></tr>';
        }

        return '<table class="text-sm"><tbody>'.$rows.'</tbody></table>';
    }

    private function endpointsTable(): string
    {
        $document = app(OpenApiBuilder::class)->build();
        $rows = '';

        foreach ((array) $document['paths'] as $path => $methods) {
            foreach ((array) $methods as $method => $operation) {
                $rows .= '<tr><td class="py-1 pe-4"><code>'.e(strtoupper((string) $method)).'</code></td>'
                    .'<td class="py-1 pe-4"><code>'.e((string) $path).'</code></td>'
                    .'<td class="py-1 pe-4"><code>'.e((string) ($operation['x-required-scope'] ?? '—')).'</code></td>'
                    .'<td class="py-1">'.e((string) $operation['summary']).'</td></tr>';
            }
        }

        return '<table class="text-sm"><tbody>'.$rows.'</tbody></table>';
    }
}
