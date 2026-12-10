<?php

use App\Enums\Billing\GatewayKey;
use App\Http\Controllers\Hooks\Billing\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

/*
| Ödeme sağlayıcısı webhook uçları (önek `/hooks`, grup `api`: oturumsuz, CSRF'siz). İmza, olay tekilliği ve oran sınırı
| `WebhookIngestor` ile `billing-webhook` sınırlayıcısındadır; yalnız bilinen sürücü adları kabul edilir.
*/
Route::post('payments/{driver}', PaymentWebhookController::class)
    ->whereIn('driver', array_column(GatewayKey::cases(), 'value'))
    ->middleware('throttle:billing-webhook')
    ->name('hooks.billing.payments');
