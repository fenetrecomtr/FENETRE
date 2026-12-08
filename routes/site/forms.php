<?php

use App\Http\Controllers\Site\FormController;
use App\Http\Controllers\Site\FormTokenController;
use App\Site\Forms\ThrottleFormSubmissions;
use App\Site\Routing\SiteRoute;

/*
|--------------------------------------------------------------------------
| Site formları: gönderim, tek kullanımlık belirteç, teşekkür sayfası
|--------------------------------------------------------------------------
| `SiteRoute` her ucu ana dil (öneksiz) ve diğer diller (`/en/...`) için kaydeder. Formlar CSRF yerine imzalı belirteç
| taşır (`FormToken`). Hatalı gönderim aynı sayfada yeniden çizilir; başarılı gönderim 303 ile teşekkür sayfasına gider.
*/

SiteRoute::post('forms/{form}', [FormController::class, 'store'], 'forms.submit')
    ->middleware(ThrottleFormSubmissions::class)
    ->where('form', 'contact|demo_request');

SiteRoute::get('forms/token/{form}', FormTokenController::class, 'forms.token')
    ->middleware('throttle:30,1')
    ->where('form', 'contact|demo_request');

SiteRoute::get('forms/thanks/{form}', [FormController::class, 'thanks'], 'forms.thanks')
    ->where('form', 'contact|demo_request');
