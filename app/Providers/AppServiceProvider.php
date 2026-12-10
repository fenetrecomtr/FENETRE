<?php

namespace App\Providers;

use App\Auth\GateRegistrar;
use App\Listeners\LogSettingsChange;
use App\Services\Integration\Console\SweepCommand;
use App\Services\Integration\IntegrationWiring;
use App\Support\Database\DropPublishedTablesAfterFullReset;
use App\Support\DesignSystem\ComponentAttributeGuard;
use App\Support\DesignSystem\ComponentManifest;
use App\Support\Lang\Locales;
use App\Support\Lang\OverrideAwareLoader;
use App\Support\Lang\OverrideStore;
use App\Support\Panel\PanelPath;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\Translation\Loader;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    /** Uygulama servislerini kaydeder. */
    public function register(): void
    {
        // Ayar farkı kayıt öncesinden kayıt sonrasına taşınır; dinleyici tek nesne olmalıdır.
        $this->app->singleton(LogSettingsChange::class);

        // Çeviri yükleyici: dil dosyaları + panelden girilen değerler (translation_overrides).
        $this->app->singleton(OverrideStore::class);
        $this->app->extend('translation.loader', fn (Loader $loader, Application $app): Loader => new OverrideAwareLoader($loader, $app->make(OverrideStore::class)));
    }

    /** Uygulama servislerini başlatır. */
    public function boot(): void
    {
        // Tembel ilişki yüklemesi (N+1) geliştirmede ve testte istisna fırlatır; üretimde sessizdir (sayfa kırılmaz).
        Model::preventLazyLoading(! $this->app->isProduction());

        // Çok dilli model alanlarında çeviri yoksa varsayılan dile düşülür.
        Translatable::fallback(fallbackLocale: config('locales.default'));

        GateRegistrar::register();

        // Markdown e-postalarda kullanıcı girdisi (ör. kayıt adı) `[metin](adres)` söz diziminden korunur: köşeli parantez ve ters eğik çizgi kaçışlanır.
        Markdown::withSecuredEncoding();

        // Tam geri alma sonrasında yeniden kurulum: paket migration'larının geride bıraktığı tablolar kaldırılır.
        Event::listen(MigrationsEnded::class, DropPublishedTablesAfterFullReset::class);

        // Şema yeniden kurulunca (ör. sıfırdan migrate) panel adresi aynası veritabanındaki ayarla eşitlenir.
        Event::listen(MigrationsEnded::class, fn () => PanelPath::refreshMirror());

        // Tüm parola alanları (davet, sıfırlama, profil) aynı kuralı kullanır; sızdırılmış parola denetimi yalnız canlıda.
        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)->letters()->mixedCase()->numbers()->uncompromised()
            : Password::min(12)->letters()->mixedCase()->numbers());

        // Tasarım sistemi bileşenlerinde nitelik yazım hatası (varient="...") geliştirmede görünür; üretimde denetim çalışmaz.
        if (! $this->app->isProduction()) {
            $guard = new ComponentAttributeGuard(ComponentManifest::shared());

            View::composer('components.ui.*', fn ($view) => $guard->inspect($view));
        }

        $this->configureFilamentDefaults();

        // Alanlar arası bildirim bağları: model olay dinleyicileri ve zamanlanmış taramalar.
        IntegrationWiring::register($this->app);

        if ($this->app->runningInConsole()) {
            $this->commands([SweepCommand::class]);
        }
    }

    /** Panel genelinde geçerli Filament varsayılanları: doğrulama adları, sunucu doğrulaması ve tarih gösterimi. */
    private function configureFilamentDefaults(): void
    {
        // Doğrulama iletilerinde alan adı etiketin kendisidir ("Marka Adı alanı zorunludur"): Filament'in
        // varsayılanı yalnız ilk harfi küçültür ("marka Adı"), Title Case etiketlerde ve Almanca isimlerde yanlış kalır.
        Field::configureUsing(fn (Field $field): Field => $field->validationAttribute(
            fn (Field $component): string => self::plainLabel($component->getLabel()),
        ));

        // Tarayıcının yerel "bu alanı doldurun" balonu yerine, uygulama dilindeki sunucu iletileri gösterilir.
        Form::configureUsing(fn (Form $form): Form => $form->extraAttributes(['novalidate' => true], merge: true));

        // Tarih seçiciler tarayıcı yerelinden bağımsız, uygulama diline uygun biçimde çalışır.
        DateTimePicker::configureUsing(fn (DateTimePicker $picker): DateTimePicker => $picker
            ->native(false)
            ->defaultDateDisplayFormat(fn (): string => Locales::dateFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => Locales::dateTimeFormat())
            ->defaultDateTimeWithSecondsDisplayFormat(fn (): string => Locales::dateTimeFormat(withSeconds: true)));

        Schema::configureUsing(fn (Schema $schema): Schema => $schema
            ->defaultDateDisplayFormat(fn (): string => Locales::dateFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => Locales::dateTimeFormat()));

        // Toplu silme yalnız `deleteAny` değil, her kaydın `delete` politikasını da uygular (korumalı kayıtlar atlanır).
        DeleteBulkAction::configureUsing(fn (DeleteBulkAction $action): DeleteBulkAction => $action->authorizeIndividualRecords('delete'));

        Table::configureUsing(fn (Table $table): Table => $table
            ->defaultDateDisplayFormat(fn (): string => Locales::dateFormat())
            ->defaultDateTimeDisplayFormat(fn (): string => Locales::dateTimeFormat()));
    }

    /** Etiket HTML içerebilir (Htmlable); doğrulama iletisi için düz metne indirilir. */
    private static function plainLabel(string|Htmlable|null $label): string
    {
        return $label instanceof Htmlable ? trim(strip_tags($label->toHtml())) : (string) $label;
    }
}
