<?php

namespace App\Filament\Pages\Api;

use App\Auth\Concerns\AuthorizesByPermission;
use App\Auth\Permission;
use App\Services\Api\ApiScope;
use App\Services\Api\OpenApiBuilder;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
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
                View::make('filament.api.base')->viewData(['baseUrl' => url('/api/v1'), 'documentUrl' => url('/api/v1/openapi.json')]),
            ]),
            Section::make(__('api.overview.sections.scopes'))->schema([
                View::make('filament.api.reference-table')->viewData(fn (): array => [
                    'columns' => [__('api.overview.columns.scope'), __('api.overview.columns.description')],
                    'rows' => array_map(fn (ApiScope $scope): array => [$scope->value, $scope->label()], ApiScope::cases()),
                    'codeColumns' => 1,
                ]),
            ]),
            Section::make(__('api.overview.sections.endpoints'))->schema([
                View::make('filament.api.reference-table')->viewData(fn (): array => [
                    'columns' => [__('api.overview.columns.method'), __('api.overview.columns.path'), __('api.overview.columns.required_scope'), __('api.overview.columns.summary')],
                    'rows' => $this->endpointRows(),
                    'codeColumns' => 3,
                ]),
            ]),
        ]);
    }

    /** @return list<list<string>> Yöntem, yol, gereken kapsam ve özet (OpenAPI belgesiyle aynı kaynak). */
    private function endpointRows(): array
    {
        $document = app(OpenApiBuilder::class)->build();
        $rows = [];

        foreach ((array) $document['paths'] as $path => $methods) {
            foreach ((array) $methods as $method => $operation) {
                $rows[] = [strtoupper((string) $method), (string) $path, (string) ($operation['x-required-scope'] ?? '—'), (string) $operation['summary']];
            }
        }

        return $rows;
    }
}
