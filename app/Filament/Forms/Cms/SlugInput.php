<?php

namespace App\Filament\Forms\Cms;

use App\Site\Routing\SlugGuard;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;

/**
 * Adres parçası (slug) alanı: başlıktan üretilir, küçük harf/rakam/tire kuralına ve ayrılmış sözcük listesine
 * uyduğu sunucuda doğrulanır. Aynı adresin başka içerikte kullanılması kayıt anında yol dizini tarafından reddedilir.
 */
final class SlugInput
{
    /**
     * @param  string  $path  Alanın form yolu (örn. `translations.tr.slug`).
     * @param  string  $sourcePath  Slug'ın türetildiği başlık alanının yolu.
     * @param  string  $locale  Dönüştürme kuralları için içerik dili.
     */
    public static function make(string $path, string $sourcePath, string $locale): TextInput
    {
        return TextInput::make($path)
            ->label(__('cms_panel.fields.slug'))
            ->helperText(__('cms_panel.helpers.slug'))
            ->maxLength((int) config('site.max_slug_length'))
            ->required(fn (Get $get): bool => filled($get($sourcePath)))
            ->prefixIcon('heroicon-o-link')
            ->rule(fn (): Closure => self::validSlug())
            ->suffixAction(
                Action::make("generate-{$locale}-".md5($path))
                    ->icon('heroicon-o-arrow-path')
                    ->tooltip(__('cms_panel.actions.generate_slug'))
                    ->action(function (Get $get, Set $set) use ($path, $sourcePath, $locale): void {
                        $source = (string) $get($sourcePath);

                        if ($source !== '') {
                            $set($path, app(SlugGuard::class)->slugify($source, $locale));
                        }
                    }),
            );
    }

    /** Başlık alanına bağlanan davranış: slug boşsa başlıktan üretir. */
    public static function deriveFrom(TextInput $title, string $slugPath, string $locale): TextInput
    {
        return $title
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $state) use ($slugPath, $locale): void {
                if (filled($state) && blank($get($slugPath))) {
                    $set($slugPath, app(SlugGuard::class)->slugify($state, $locale));
                }
            });
    }

    /** @return Closure(string, mixed, Closure): void */
    private static function validSlug(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (filled($value) && ! app(SlugGuard::class)->isValid((string) $value)) {
                $fail(__('cms.errors.slug_invalid', ['slug' => (string) $value]));
            }
        };
    }
}
