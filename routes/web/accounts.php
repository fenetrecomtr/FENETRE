<?php

use App\Http\Controllers\Accounts\LoginController;
use App\Http\Controllers\Accounts\LogoutController;
use App\Http\Controllers\Accounts\PasswordController;
use App\Http\Controllers\Accounts\RegisterController;
use App\Http\Controllers\Accounts\TwoFactorController;
use App\Http\Controllers\Accounts\VerificationController;
use App\Http\Middleware\AccountPage;
use App\Services\Accounts\AccountUrls;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hesap ekranları
|--------------------------------------------------------------------------
| Giriş (yönetici ve müşteri), kayıt, parola, e-posta doğrulama, ikinci adım ve çıkış. Adresler dile özeldir
| (`config/accounts.php`): ana dil öneksiz, diğerleri önekli; rota adı `account.{ekran}.{dil}`. Yanıtlar önbelleğe ve
| dizine girmez (`AccountPage`). Asıl hız sınırları serviste (e-posta ve IP bazlı); rota sınırı ek güvencedir.
*/
$urls = app(AccountUrls::class);

foreach ($urls->locales() as $locale) {
    $at = fn (string $page): string => trim($urls->path($page, $locale), '/');

    Route::middleware(AccountPage::class.':'.$locale)->group(function () use ($at, $locale): void {
        $limit = 'throttle:60,1,accounts';

        Route::get($at('login'), [LoginController::class, 'show'])->name("account.login.{$locale}");
        Route::post($at('login'), [LoginController::class, 'store'])->middleware($limit)->name("account.login.store.{$locale}");

        Route::get($at('register'), [RegisterController::class, 'show'])->name("account.register.{$locale}");
        Route::post($at('register'), [RegisterController::class, 'store'])->middleware($limit)->name("account.register.store.{$locale}");

        Route::get($at('forgot'), [PasswordController::class, 'request'])->name("account.forgot.{$locale}");
        Route::post($at('forgot'), [PasswordController::class, 'send'])->middleware($limit)->name("account.forgot.store.{$locale}");

        Route::get($at('reset').'/{token}', [PasswordController::class, 'edit'])->where('token', '[A-Za-z0-9]+')->middleware($limit)->name("account.reset.{$locale}");
        Route::post($at('reset').'/{token}', [PasswordController::class, 'update'])->where('token', '[A-Za-z0-9]+')->middleware($limit)->name("account.reset.store.{$locale}");

        Route::get($at('verify'), [VerificationController::class, 'notice'])->name("account.verify.{$locale}");
        Route::post($at('verify'), [VerificationController::class, 'resend'])->middleware($limit)->name("account.verify.store.{$locale}");
        Route::get($at('verify').'/{account}', [VerificationController::class, 'confirm'])->whereUlid('account')->middleware($limit)->name("account.verify.confirm.{$locale}");
        Route::post($at('verify').'/{account}', [VerificationController::class, 'verify'])->whereUlid('account')->middleware($limit)->name("account.verify.confirm.store.{$locale}");

        Route::get($at('two-factor'), [TwoFactorController::class, 'show'])->name("account.two-factor.{$locale}");
        Route::post($at('two-factor'), [TwoFactorController::class, 'store'])->middleware($limit)->name("account.two-factor.store.{$locale}");

        Route::post($at('logout'), LogoutController::class)->middleware($limit)->name("account.logout.{$locale}");
    });
}
